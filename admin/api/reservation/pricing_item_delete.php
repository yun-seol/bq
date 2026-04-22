<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }
if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }
$actorAdminId = $_SESSION['admin_user']['id'] ?? null;

$input = $_POST;
if (empty($input) && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
  $raw = file_get_contents('php://input');
  $input = json_decode($raw, true) ?: [];
}

$id = isset($input['id']) ? (int)$input['id'] : 0;
if ($id <= 0) { echo json_encode(['success'=>false,'message'=>'유효하지 않은 ID']); exit; }

try {
  $pdo->beginTransaction();
  $st = $pdo->prepare('SELECT * FROM group_reservation_pricing_items WHERE id=?');
  $st->execute([$id]);
  $before = $st->fetch(PDO::FETCH_ASSOC) ?: null;

  $stmt = $pdo->prepare('DELETE FROM group_reservation_pricing_items WHERE id=?');
  $stmt->execute([$id]);

  try {
    $log = $pdo->prepare('INSERT INTO group_reservation_audit_log (action, entity, entity_id, details, actor_ip) VALUES (?,?,?,?,?)');
    $log->execute([
      'pricing_item_delete','pricing_item',(string)$id,
      json_encode(['before'=>$before,'actor_admin_id'=>$actorAdminId], JSON_UNESCAPED_UNICODE),
      $_SERVER['REMOTE_ADDR'] ?? null
    ]);
  } catch (Throwable $e) { /* ignore */ }

  $pdo->commit();
  echo json_encode(['success'=>true]);
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
