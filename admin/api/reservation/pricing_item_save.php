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
$label = trim((string)($input['label'] ?? ''));
$amount = (int)($input['amount'] ?? 0);
$sort_order = isset($input['sort_order']) ? (int)$input['sort_order'] : 0;
$active = isset($input['active']) ? (int)$input['active'] : 1;

if ($label === '') { echo json_encode(['success'=>false,'message'=>'라벨을 입력하세요.']); exit; }
if ($amount < 0 || $amount > 100000000) { echo json_encode(['success'=>false,'message'=>'금액이 유효하지 않습니다. (0~100,000,000)']); exit; }
if ($sort_order < 0) $sort_order = 0;
$active = $active ? 1 : 0;

try {
  $pdo->beginTransaction();
  $before = null;
  if ($id > 0) {
    $st = $pdo->prepare('SELECT * FROM group_reservation_pricing_items WHERE id=?');
    $st->execute([$id]);
    $before = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    $stmt = $pdo->prepare('UPDATE group_reservation_pricing_items SET label=?, amount=?, sort_order=?, active=? WHERE id=?');
    $stmt->execute([$label,$amount,$sort_order,$active,$id]);
  } else {
    $stmt = $pdo->prepare('INSERT INTO group_reservation_pricing_items (label, amount, sort_order, active) VALUES (?,?,?,?)');
    $stmt->execute([$label,$amount,$sort_order,$active]);
    $id = (int)$pdo->lastInsertId();
  }

  // Fetch updated row
  $row = null;
  $st2 = $pdo->prepare('SELECT id, label, amount, sort_order, active, updated_at, created_at FROM group_reservation_pricing_items WHERE id=?');
  $st2->execute([$id]);
  $row = $st2->fetch(PDO::FETCH_ASSOC) ?: null;

  // Audit log
  try {
    $log = $pdo->prepare('INSERT INTO group_reservation_audit_log (action, entity, entity_id, details, actor_ip) VALUES (?,?,?,?,?)');
    $log->execute([
      'pricing_item_save','pricing_item',(string)$id,
      json_encode(['before'=>$before,'after'=>$row,'actor_admin_id'=>$actorAdminId], JSON_UNESCAPED_UNICODE),
      $_SERVER['REMOTE_ADDR'] ?? null
    ]);
  } catch (Throwable $e) { /* ignore */ }

  $pdo->commit();
  echo json_encode(['success'=>true,'item'=>$row], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
