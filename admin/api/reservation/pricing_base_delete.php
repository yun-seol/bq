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
  $st = $pdo->prepare('SELECT * FROM group_reservation_pricing_base WHERE id=?');
  $st->execute([$id]);
  $before = $st->fetch(PDO::FETCH_ASSOC) ?: null;

  $stmt = $pdo->prepare('DELETE FROM group_reservation_pricing_base WHERE id=?');
  $stmt->execute([$id]);

  // 레거시 단일행 가격 동기화 (child/teen/adult 코드 기준)
  try {
    $q = $pdo->query("SELECT code, amount FROM group_reservation_pricing_base WHERE code IN ('child','teen','adult') AND active=1");
    $map = [];
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) { $map[$r['code']] = (int)$r['amount']; }
    $child = $map['child'] ?? 1000; $teen = $map['teen'] ?? 1500; $adult = $map['adult'] ?? 2000;
    $up = $pdo->prepare("INSERT INTO group_reservation_pricing (id, price_child, price_teen, price_adult) VALUES (1,?,?,?)
      ON DUPLICATE KEY UPDATE price_child=VALUES(price_child), price_teen=VALUES(price_teen), price_adult=VALUES(price_adult)");
    $up->execute([$child,$teen,$adult]);
  } catch (Throwable $e) { /* ignore */ }

  try {
    $log = $pdo->prepare('INSERT INTO group_reservation_audit_log (action, entity, entity_id, details, actor_ip) VALUES (?,?,?,?,?)');
    $log->execute([
      'pricing_base_delete','pricing_base',(string)$id,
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
