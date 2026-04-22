<?php
require_once __DIR__ . '/../../admin/config/Database.php';
require_once __DIR__ . '/../../admin/config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

$input = $_POST;
if (empty($input) && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
  $raw = file_get_contents('php://input');
  $input = json_decode($raw, true) ?: [];
}

$date = isset($input['reserved_date']) ? (string)$input['reserved_date'] : '';
$slot = isset($input['slot_code']) ? (string)$input['slot_code'] : null; // '09-11','11-13','13-15','15-17'
$name = trim((string)($input['name'] ?? ''));
$phone = trim((string)($input['phone'] ?? ''));
$email = isset($input['email']) ? trim((string)$input['email']) : null;
$tel = isset($input['tel']) ? trim((string)$input['tel']) : null;
$mobile = isset($input['mobile']) ? trim((string)$input['mobile']) : null;
$group = trim((string)($input['group_name'] ?? ''));
$people = (int)($input['people_count'] ?? 0);
$child = (int)($input['child_count'] ?? 0);
$teen  = (int)($input['teen_count'] ?? 0);
$adult = (int)($input['adult_count'] ?? 0);
$free  = (int)($input['free_count'] ?? 0);
$pricingBreakdownRaw = $input['pricing_breakdown'] ?? null;
$memo = isset($input['memo']) ? (string)$input['memo'] : null;

if ($free < 0) $free = 0;

$pricingBreakdown = null;
if ($pricingBreakdownRaw !== null && $pricingBreakdownRaw !== '') {
  if (is_string($pricingBreakdownRaw)) {
    $pricingBreakdown = json_decode($pricingBreakdownRaw, true);
  } else {
    $pricingBreakdown = $pricingBreakdownRaw;
  }
  if (!is_array($pricingBreakdown)) { $pricingBreakdown = null; }
}

if ($people <= 0) { $people = $child + $teen + $adult + $free; }
if (is_array($pricingBreakdown)) {
  $paidSum = 0;
  $bChild = 0; $bTeen = 0; $bAdult = 0;
  foreach ($pricingBreakdown as $it) {
    $cnt = (int)($it['count'] ?? 0);
    if ($cnt <= 0) continue;
    $paidSum += $cnt;
    $code = (string)($it['code'] ?? '');
    if ($code === 'child') $bChild += $cnt;
    else if ($code === 'teen') $bTeen += $cnt;
    else if ($code === 'adult') $bAdult += $cnt;
  }
  $child = $bChild;
  $teen = $bTeen;
  $adult = $bAdult;
  if (($paidSum + $free) > $people) { $people = $paidSum + $free; }
}
if (($child + $teen + $adult + $free) > $people) { $people = $child + $teen + $adult + $free; }
if ($free > $people) { $free = $people; }
if ($date === '' || $name === '' || $phone === '' || $people <= 0 || !$slot) {
  echo json_encode(['success'=>false,'message'=>'필수 항목 누락']); exit;
}

try {
  // 휴일 체크
  $st = $pdo->prepare('SELECT 1 FROM group_reservation_holidays WHERE holiday_date = ? LIMIT 1');
  $st->execute([$date]);
  if ($st->fetch()) { echo json_encode(['success'=>false,'message'=>'휴일에는 예약할 수 없습니다.']); exit; }

  // 주간 요일 휴무 체크 및 주말 제한
  $w = (int)date('w', strtotime($date));
  if ($w === 0 || $w === 6) { echo json_encode(['success'=>false,'message'=>'주말에는 단체예약이 불가합니다.']); exit; }
  $st2 = $pdo->prepare('SELECT is_closed FROM group_reservation_weekly_closed WHERE weekday = ?');
  $st2->execute([$w]);
  $row = $st2->fetch(PDO::FETCH_ASSOC);
  if ($row && (int)$row['is_closed'] === 1) { echo json_encode(['success'=>false,'message'=>'해당 요일은 정기 휴무일입니다.']); exit; }
  // 화요일 대체휴무
  if ($w === 2) {
    $mon = date('Y-m-d', strtotime($date.' -1 day'));
    $stW = $pdo->prepare('SELECT is_closed FROM group_reservation_weekly_closed WHERE weekday = 1');
    $stW->execute(); $rw = $stW->fetch(PDO::FETCH_ASSOC);
    // Exclude "정기휴무" entries from substitute-holiday trigger
    $stH = $pdo->prepare('SELECT title FROM group_reservation_holidays WHERE holiday_date = ? LIMIT 1');
    $stH->execute([$mon]);
    $title = $stH->fetchColumn();
    $isMonHoliday = false;
    if ($title !== false) {
      $t = trim((string)$title);
      $isMonHoliday = ($t === '' || strpos($t, '정기휴무') !== 0);
    }
    if ($rw && (int)$rw['is_closed'] === 1 && $isMonHoliday) { echo json_encode(['success'=>false,'message'=>'대체휴무일에는 예약할 수 없습니다.']); exit; }
  }

  // 회차/정원
  if (!$slot || trim((string)$slot) === '') { echo json_encode(['success'=>false,'message'=>'잘못된 회차 코드']); exit; }
  $stT = $pdo->prepare('SELECT capacity, reserved_count FROM group_reservation_timeslots WHERE reserved_date = ? AND slot_code = ?');
  $stT->execute([$date,$slot]);
  $ts = $stT->fetch(PDO::FETCH_ASSOC);
  if (!$ts) { echo json_encode(['success'=>false,'message'=>'해당 회차는 운영되지 않습니다.']); exit; }
  $cap = (int)($ts['capacity'] ?? 0);
  $used = (int)($ts['reserved_count'] ?? 0);
  if ($cap <= 0 || ($used + $people) > $cap) { echo json_encode(['success'=>false,'message'=>'해당 회차의 잔여 정원이 부족합니다.']); exit; }

  // 요금 계산
  $amount = 0;
  $pricingBreakdownToStore = null;
  if (is_array($pricingBreakdown) && count($pricingBreakdown) > 0) {
    $pbRows = [];
    try {
      $pbRows = $pdo->query('SELECT id, code, label, amount FROM group_reservation_pricing_base')->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) { $pbRows = []; }
    $pbById = [];
    foreach ($pbRows as $p) { $pbById[(int)$p['id']] = $p; }
    $out = [];
    foreach ($pricingBreakdown as $it) {
      $cnt = (int)($it['count'] ?? 0);
      if ($cnt <= 0) continue;
      $id = (int)($it['id'] ?? 0);
      $code = (string)($it['code'] ?? '');
      $pb = $id > 0 && isset($pbById[$id]) ? $pbById[$id] : null;
      $label = $pb ? (string)($pb['label'] ?? '') : (string)($it['label'] ?? '');
      $unit = $pb ? (int)($pb['amount'] ?? 0) : (int)($it['amount'] ?? 0);
      $finalCode = $pb ? (string)($pb['code'] ?? $code) : $code;
      $sub = $cnt * $unit;
      $amount += $sub;
      $out[] = ['id'=>$id,'code'=>$finalCode,'label'=>$label,'amount'=>$unit,'count'=>$cnt,'subtotal'=>$sub];
    }
    $pricingBreakdownToStore = json_encode($out, JSON_UNESCAPED_UNICODE);
  } else {
    $pr = $pdo->query('SELECT price_child, price_teen, price_adult FROM group_reservation_pricing WHERE id=1')->fetch(PDO::FETCH_ASSOC);
    $pc = (int)($pr['price_child'] ?? 1000);
    $pt = (int)($pr['price_teen'] ?? 1500);
    $pa = (int)($pr['price_adult'] ?? 2000);
    if (($child+$teen+$adult) <= 0) { $adult = max(0, $people - $free); $child = 0; $teen = 0; }
    $amount = ($child*$pc) + ($teen*$pt) + ($adult*$pa);
    $pricingBreakdownToStore = null;
  }

  // 트랜잭션: 정원 업데이트 + 예약 생성
  $pdo->beginTransaction();
  $up = $pdo->prepare('UPDATE group_reservation_timeslots SET reserved_count = reserved_count + ? WHERE reserved_date = ? AND slot_code = ? AND (capacity - reserved_count) >= ?');
  $up->execute([$people,$date,$slot,$people]);
  if ($up->rowCount() === 0) { $pdo->rollBack(); echo json_encode(['success'=>false,'message'=>'정원 초과로 예약할 수 없습니다.']); exit; }

  $stmt = $pdo->prepare('INSERT INTO group_reservations (reserved_date, slot_code, name, phone, email, tel, mobile, group_name, people_count, child_count, teen_count, adult_count, free_count, pricing_breakdown, memo, total_amount, status, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,? ,"pending",NOW())');
  $stmt->execute([$date,$slot,$name,$phone,$email,$tel,$mobile,$group,$people,$child,$teen,$adult,$free,$pricingBreakdownToStore,$memo,$amount]);
  $newId = $pdo->lastInsertId();
  $pdo->commit();
  echo json_encode(['success'=>true,'id'=>$newId,'total_amount'=>$amount]);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
