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
$code = trim((string)($input['code'] ?? ''));
$label = trim((string)($input['label'] ?? ''));
$amount = (int)($input['amount'] ?? 0);
$sort_order = isset($input['sort_order']) ? (int)$input['sort_order'] : 0;
$active = isset($input['active']) ? (int)$input['active'] : 1;

if ($label === '') { echo json_encode(['success'=>false,'message'=>'라벨을 입력하세요.']); exit; }
if ($amount < 0 || $amount > 100000000) { echo json_encode(['success'=>false,'message'=>'금액이 유효하지 않습니다. (0~100,000,000)']); exit; }
if ($sort_order < 0) $sort_order = 0;
$active = $active ? 1 : 0;
if ($code === '') { $code = null; }

try {
  $pdo->beginTransaction();

  // Code uniqueness check when provided
  if ($code !== null) {
    $st = $pdo->prepare('SELECT id FROM group_reservation_pricing_base WHERE code = ?' . ($id>0 ? ' AND id <> ?' : ''));
    if ($id>0) { $st->execute([$code, $id]); } else { $st->execute([$code]); }
    if ($st->fetch()) { echo json_encode(['success'=>false,'message'=>'코드가 중복됩니다. 다른 코드를 입력하세요.']); $pdo->rollBack(); exit; }
  }

  $before = null;
  if ($id > 0) {
    $stb = $pdo->prepare('SELECT * FROM group_reservation_pricing_base WHERE id=?');
    $stb->execute([$id]);
    $before = $stb->fetch(PDO::FETCH_ASSOC) ?: null;
    $stmt = $pdo->prepare('UPDATE group_reservation_pricing_base SET code=?, label=?, amount=?, sort_order=?, active=? WHERE id=?');
    $stmt->execute([$code, $label, $amount, $sort_order, $active, $id]);
  } else {
    $stmt = $pdo->prepare('INSERT INTO group_reservation_pricing_base (code, label, amount, sort_order, active) VALUES (?,?,?,?,?)');
    $stmt->execute([$code, $label, $amount, $sort_order, $active]);
    $id = (int)$pdo->lastInsertId();
  }

  // Fetch updated row
  $st2 = $pdo->prepare('SELECT id, code, label, amount, sort_order, active, updated_at, created_at FROM group_reservation_pricing_base WHERE id=?');
  $st2->execute([$id]);
  $row = $st2->fetch(PDO::FETCH_ASSOC) ?: null;

  // Sync legacy single-row pricing for compatibility when codes are child/teen/adult
  try {
    $codes = ['child','teen','adult'];
    $map = [];
    $q = $pdo->query("SELECT code, amount FROM group_reservation_pricing_base WHERE code IN ('child','teen','adult') AND active=1");
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) { $map[$r['code']] = (int)$r['amount']; }
    $child = $map['child'] ?? 1000; $teen = $map['teen'] ?? 1500; $adult = $map['adult'] ?? 2000;
    $up = $pdo->prepare("INSERT INTO group_reservation_pricing (id, price_child, price_teen, price_adult) VALUES (1,?,?,?)
      ON DUPLICATE KEY UPDATE price_child=VALUES(price_child), price_teen=VALUES(price_teen), price_adult=VALUES(price_adult)");
    $up->execute([$child,$teen,$adult]);
  } catch (Throwable $e) { /* ignore */ }

  // Audit log
  try {
    $log = $pdo->prepare('INSERT INTO group_reservation_audit_log (action, entity, entity_id, details, actor_ip) VALUES (?,?,?,?,?)');
    $log->execute([
      'pricing_base_save','pricing_base',(string)$id,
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
