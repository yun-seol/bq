<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }
// Admin session for actor info
if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }
$actorAdminId = $_SESSION['admin_user']['id'] ?? null;

$input = $_POST;
if (empty($input) && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
  $raw = file_get_contents('php://input');
  $input = json_decode($raw, true) ?: [];
}

$child = (int)($input['price_child'] ?? 1000);
$teen  = (int)($input['price_teen'] ?? 1500);
$adult = (int)($input['price_adult'] ?? 2000);

try {
  // 검증: 음수 금지, 상한 제한
  foreach ([['val'=>$child,'name'=>'어린이'],['val'=>$teen,'name'=>'청소년·군인'],['val'=>$adult,'name'=>'일반']] as $it){
    if ($it['val'] < 0 || $it['val'] > 100000) { echo json_encode(['success'=>false,'message'=>$it['name'].' 요금이 유효하지 않습니다. (0~100000)']); exit; }
  }

  $pdo->beginTransaction();
  // 기존 값 조회
  $before = $pdo->query('SELECT price_child, price_teen, price_adult FROM group_reservation_pricing WHERE id=1')->fetch(PDO::FETCH_ASSOC) ?: null;

  $stmt = $pdo->prepare("INSERT INTO group_reservation_pricing (id, price_child, price_teen, price_adult) VALUES (1,?,?,?)
    ON DUPLICATE KEY UPDATE price_child=VALUES(price_child), price_teen=VALUES(price_teen), price_adult=VALUES(price_adult)");
  $stmt->execute([$child,$teen,$adult]);

  // 감사 로그 기록
  try {
    $log = $pdo->prepare("INSERT INTO group_reservation_audit_log (action, entity, entity_id, details, actor_ip) VALUES (?,?,?,?,?)");
    $log->execute([
      'pricing_save','pricing','1',
      json_encode(['before'=>$before, 'after'=>['price_child'=>$child,'price_teen'=>$teen,'price_adult'=>$adult], 'actor_admin_id'=>$actorAdminId], JSON_UNESCAPED_UNICODE),
      $_SERVER['REMOTE_ADDR'] ?? null
    ]);
  } catch (Throwable $e) { /* ignore */ }

  $pdo->commit();
  echo json_encode(['success'=>true]);
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
