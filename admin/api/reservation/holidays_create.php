<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

$input = $_POST;
if (empty($input) && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
  $raw = file_get_contents('php://input');
  $input = json_decode($raw, true) ?: [];
}
$date = isset($input['holiday_date']) ? (string)$input['holiday_date'] : '';
$title = isset($input['title']) ? trim((string)$input['title']) : '';
if ($date === '') { echo json_encode(['success'=>false,'message'=>'holiday_date 필요']); exit; }
try {
  $stmt = $pdo->prepare('INSERT INTO group_reservation_holidays (holiday_date, title, created_at) VALUES (?, ?, NOW())');
  $stmt->execute([$date, $title !== '' ? $title : null]);
  echo json_encode(['success'=>true,'id'=>$pdo->lastInsertId()]);
} catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }
