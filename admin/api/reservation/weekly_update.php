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

$items = isset($input['items']) && is_array($input['items']) ? $input['items'] : null;
if (!is_array($items)) { echo json_encode(['success'=>false,'message'=>'items 배열이 필요합니다.']); exit; }

try {
  $pdo->beginTransaction();
  $pdo->exec('DELETE FROM group_reservation_weekly_closed');
  $stmt = $pdo->prepare('INSERT INTO group_reservation_weekly_closed (weekday, is_closed) VALUES (?, ?)');
  foreach ($items as $it) {
    $w = (int)($it['weekday'] ?? -1);
    $c = (int)($it['is_closed'] ?? 0);
    if ($w < 0 || $w > 6) continue;
    $stmt->execute([$w, $c ? 1 : 0]);
  }
  $pdo->commit();
  echo json_encode(['success'=>true]);
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
