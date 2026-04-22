<?php
// 2025-2035년까지 모든 월요일을 group_reservation_holidays 테이블에 등록하는 API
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

try {
  $pdo = Database::getInstance()->getConnection();
  
  $startYear = 2025;
  $endYear = 2035;
  
  $mondays = [];
  
  // 2025년 1월 1일부터 2035년 12월 31일까지 모든 월요일 찾기
  $startDate = new DateTime("$startYear-01-01");
  $endDate = new DateTime("$endYear-12-31");
  
  // 첫 번째 월요일 찾기
  $current = clone $startDate;
  while ($current->format('N') != 1) { // 1 = Monday
    $current->modify('+1 day');
  }
  
  // 모든 월요일 수집
  while ($current <= $endDate) {
    $mondays[] = $current->format('Y-m-d');
    $current->modify('+7 days');
  }
  
  $pdo->beginTransaction();
  
  // 기존 데이터 삭제 (2025-2035년 범위)
  $delStmt = $pdo->prepare('DELETE FROM group_reservation_holidays WHERE holiday_date >= ? AND holiday_date <= ?');
  $delStmt->execute(["$startYear-01-01", "$endYear-12-31"]);
  
  // 월요일 데이터 삽입
  $insStmt = $pdo->prepare('INSERT INTO group_reservation_holidays (holiday_date, title, created_at) VALUES (?, ?, NOW())');
  
  $insertedCount = 0;
  foreach ($mondays as $monday) {
    $insStmt->execute([$monday, '정기휴무(월요일)']);
    $insertedCount++;
  }
  
  $pdo->commit();
  
  echo json_encode([
    'success' => true,
    'message' => '월요일 휴일 데이터가 성공적으로 등록되었습니다.',
    'inserted_count' => $insertedCount,
    'date_range' => "$startYear-01-01 ~ $endYear-12-31"
  ], JSON_UNESCAPED_UNICODE);
  
} catch (Throwable $e) {
  if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
    $pdo->rollBack();
  }
  echo json_encode([
    'success' => false,
    'error' => $e->getMessage()
  ], JSON_UNESCAPED_UNICODE);
}
