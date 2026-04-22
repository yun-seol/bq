<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

$date = isset($_GET['date']) ? (string)$_GET['date'] : '';
if ($date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { echo json_encode(['success'=>false,'message'=>'date(YYYY-MM-DD) 필요']); exit; }

try {
  $stmt = $pdo->prepare("SELECT slot_code, start_time, end_time, slot_label, capacity, reserved_count, note FROM group_reservation_timeslots WHERE reserved_date = ? ORDER BY start_time IS NULL, start_time ASC, slot_code ASC");
  $stmt->execute([$date]);
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

  $map = [];
  $pref = [];
  foreach ($rows as $r) {
    $code = (string)($r['slot_code'] ?? '');
    if ($code === '') continue;
    $hasTime = !empty($r['start_time']);
    if (isset($map[$code])) {
      // Prefer rows having start_time/end_time/label (new schema). Do not let legacy NULL-time rows override.
      if (!empty($pref[$code]) && !$hasTime) { continue; }
      if (empty($pref[$code]) && $hasTime) { /* upgrade */ }
    }
    $pref[$code] = $hasTime ? 1 : ($pref[$code] ?? 0);
    $map[$code] = ['capacity'=>(int)($r['capacity'] ?? 0),'reserved_count'=>(int)($r['reserved_count'] ?? 0),'note'=>$r['note'] ?? null];
  }

  // Pricing
  $pr = $pdo->query("SELECT price_child, price_teen, price_adult FROM group_reservation_pricing WHERE id=1")->fetch(PDO::FETCH_ASSOC) ?: ['price_child'=>1000,'price_teen'=>1500,'price_adult'=>2000];

  // Pricing base (dynamic pricing categories)
  try {
    $stmtPb = $pdo->query("SELECT id, code, label, amount, sort_order FROM group_reservation_pricing_base WHERE active=1 ORDER BY sort_order ASC, id ASC");
    $pricingBase = $stmtPb->fetchAll(PDO::FETCH_ASSOC) ?: [];
  } catch (Throwable $e) {
    $pricingBase = [];
  }

  echo json_encode(['success'=>true,'date'=>$date,'timeslots'=>$map,'timeslots_list'=>$rows,'pricing'=>$pr,'pricing_base'=>$pricingBase], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
