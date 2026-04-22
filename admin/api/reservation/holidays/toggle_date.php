<?php
// 특정 날짜의 휴일 상태를 토글하는 API
// POST Body: { date: "YYYY-MM-DD" }
require_once __DIR__ . '/../../../config/Database.php';
require_once __DIR__ . '/../../../config/config.php';

header('Content-Type: application/json; charset=utf-8');

if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }

// Basic auth check
if (isset($requireAdminAuth) && $requireAdminAuth === true) {
  if (empty($_SESSION['admin_user'])) { 
    echo json_encode(['success'=>false,'error'=>'unauthorized']); 
    exit; 
  }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  echo json_encode(['success'=>false,'error'=>'POST method required']);
  exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true) ?: [];

$date = $data['date'] ?? '';

// Validate date format
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
  echo json_encode(['success'=>false,'error'=>'Invalid date format. Use YYYY-MM-DD']);
  exit;
}

try {
  $pdo = Database::getInstance()->getConnection();
  
  // 해당 날짜가 이미 존재하는지 확인
  $checkStmt = $pdo->prepare('SELECT id FROM group_reservation_holidays WHERE holiday_date = ?');
  $checkStmt->execute([$date]);
  $exists = $checkStmt->fetch(PDO::FETCH_ASSOC);
  
  if ($exists) {
    // 존재하면 삭제 (휴일 해제)
    $delStmt = $pdo->prepare('DELETE FROM group_reservation_holidays WHERE holiday_date = ?');
    $delStmt->execute([$date]);
    
    echo json_encode([
      'success' => true,
      'action' => 'removed',
      'date' => $date,
      'message' => '휴일이 해제되었습니다.'
    ], JSON_UNESCAPED_UNICODE);
  } else {
    // 존재하지 않으면 추가 (휴일 설정)
    $insStmt = $pdo->prepare('INSERT INTO group_reservation_holidays (holiday_date, title, created_at) VALUES (?, ?, NOW())');
    $insStmt->execute([$date, '관리자 지정 휴일']);
    
    echo json_encode([
      'success' => true,
      'action' => 'added',
      'date' => $date,
      'message' => '휴일로 설정되었습니다.'
    ], JSON_UNESCAPED_UNICODE);
  }
  
} catch (Throwable $e) {
  echo json_encode([
    'success' => false,
    'error' => $e->getMessage()
  ], JSON_UNESCAPED_UNICODE);
}
