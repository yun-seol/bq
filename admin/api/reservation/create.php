<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try {
  try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }
  // Admin session for actor info (if any)
  if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }
  $actorAdminId = $_SESSION['admin_user']['id'] ?? null;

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
  // Attachment (multipart/form-data) with security checks
  $attachmentWebPath = null;
  if (!empty($_FILES['attachment']) && is_uploaded_file($_FILES['attachment']['tmp_name'])) {
    $maxSize = 10 * 1024 * 1024; // 10MB
    $allowedExt = ['pdf','png','jpg','jpeg','doc','docx','xls','xlsx'];
    $allowedMime = [
      'application/pdf','image/png','image/jpeg',
      'application/msword','application/vnd.openxmlformats-officedocument.wordprocessingml.document',
      'application/vnd.ms-excel','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
    ];
    $size = (int)($_FILES['attachment']['size'] ?? 0);
    if ($size <= 0 || $size > $maxSize) { echo json_encode(['success'=>false,'message'=>'첨부파일 크기가 허용 범위를 초과했습니다. (최대 10MB)']); exit; }
    $ext = strtolower((string)pathinfo($_FILES['attachment']['name'], PATHINFO_EXTENSION));
    if ($ext && !in_array($ext, $allowedExt, true)) { echo json_encode(['success'=>false,'message'=>'허용되지 않은 파일 형식입니다.']); exit; }
    $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : false;
    $mime = $finfo ? finfo_file($finfo, $_FILES['attachment']['tmp_name']) : null; if ($finfo) finfo_close($finfo);
    if ($mime && !in_array($mime, $allowedMime, true)) { echo json_encode(['success'=>false,'message'=>'허용되지 않은 파일 형식입니다.']); exit; }

    $baseDir = dirname(__DIR__, 3); // /home/plant/html
    $uploadDir = $baseDir . '/uploads/reservations';
    if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0775, true); }
    $safeName = 'att_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . ($ext ? ('.' . preg_replace('/[^a-zA-Z0-9]/','', $ext)) : '');
    $dest = $uploadDir . '/' . $safeName;
    if (!@move_uploaded_file($_FILES['attachment']['tmp_name'], $dest)) {
      echo json_encode(['success'=>false,'message'=>'첨부파일 저장에 실패했습니다.']); exit;
    }
    $attachmentWebPath = '/uploads/reservations/' . $safeName;
  }

if ($free < 0) $free = 0;

// pricing_breakdown (dynamic)
$pricingBreakdown = null;
if ($pricingBreakdownRaw !== null && $pricingBreakdownRaw !== '') {
  if (is_string($pricingBreakdownRaw)) {
    $pricingBreakdown = json_decode($pricingBreakdownRaw, true);
  } else {
    $pricingBreakdown = $pricingBreakdownRaw;
  }
  if (!is_array($pricingBreakdown)) { $pricingBreakdown = null; }
}

// If people_count not provided, build from counts
if ($people <= 0) { $people = $child + $teen + $adult + $free; }

// If breakdown exists, trust it for paid counts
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

// If detailed counts exceed people_count, trust the breakdown
if (($child + $teen + $adult + $free) > $people) { $people = $child + $teen + $adult + $free; }
if ($free > $people) { $free = $people; }
if ($date === '' || $name === '' || $phone === '' || $people <= 0 || !$slot) {
  echo json_encode(['success'=>false,'message'=>'필수 항목 누락']); exit;
}

  // 휴일 체크
  $st = $pdo->prepare('SELECT 1 FROM group_reservation_holidays WHERE holiday_date = ? LIMIT 1');
  $st->execute([$date]);
  if ($st->fetch()) { echo json_encode(['success'=>false,'message'=>'휴일에는 예약할 수 없습니다.']); exit; }

  // 회차 정원 체크기 및 금액 계산
  if (!$slot || trim((string)$slot) === '') { echo json_encode(['success'=>false,'message'=>'잘못된 회차 코드']); exit; }
  $stT = $pdo->prepare('SELECT capacity, reserved_count FROM group_reservation_timeslots WHERE reserved_date = ? AND slot_code = ?');
  $stT->execute([$date, $slot]);
  $ts = $stT->fetch(PDO::FETCH_ASSOC);
  if (!$ts) { echo json_encode(['success'=>false,'message'=>'해당 회차는 운영되지 않습니다.']); exit; }
  $cap = (int)($ts['capacity'] ?? 0);
  $used = (int)($ts['reserved_count'] ?? 0);
  if ($cap <= 0 || ($used + $people) > $cap) { echo json_encode(['success'=>false,'message'=>'해당 회차의 잔여 정원이 부족합니다.']); exit; }

  // 요금 계산
  $amount = 0;
  $pricingBreakdownToStore = null;
  if (is_array($pricingBreakdown) && count($pricingBreakdown) > 0) {
    // Load pricing base (id -> label/amount/code)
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
    // Legacy pricing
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

  $stmt = $pdo->prepare('INSERT INTO group_reservations (reserved_date, slot_code, name, phone, email, tel, mobile, group_name, people_count, child_count, teen_count, adult_count, free_count, pricing_breakdown, memo, total_amount, attachment_path, status, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?, ?, ?, "pending",NOW())');
  $stmt->execute([$date,$slot,$name,$phone,$email,$tel,$mobile,$group,$people,$child,$teen,$adult,$free,$pricingBreakdownToStore,$memo,$amount,$attachmentWebPath]);
  $newId = $pdo->lastInsertId();
  $pdo->commit();
  // 감사 로그 (best-effort)
  try {
    $log = $pdo->prepare('INSERT INTO group_reservation_audit_log (action, entity, entity_id, details, actor_ip) VALUES (?,?,?,?,?)');
    $log->execute([
      'reservation_create','reservation',(string)$newId,
      json_encode(['reserved_date'=>$date,'slot_code'=>$slot,'people_count'=>$people,'group_name'=>$group,'actor_admin_id'=>$actorAdminId], JSON_UNESCAPED_UNICODE),
      $_SERVER['REMOTE_ADDR'] ?? null
    ]);
  } catch (Throwable $e) { /* ignore */ }
  try {
    require_once __DIR__ . '/../../services/NotificationService.php';
    $kakaoResName = isset($_POST['kakao_res_name']) ? (string)$_POST['kakao_res_name'] : $name;
    $kakaoResDate = isset($_POST['kakao_res_date']) ? (string)$_POST['kakao_res_date'] : $date;
    $kakaoResNums = isset($_POST['kakao_res_nums']) ? (string)$_POST['kakao_res_nums'] : (string)max(0, (int)$people - 1);
    $kakaoResPhone = isset($_POST['kakao_res_phone']) ? (string)$_POST['kakao_res_phone'] : $phone;
    $kChild = isset($_POST['kakao_child_num']) ? (string)$_POST['kakao_child_num'] : (string)$child;
    $kCitizen = isset($_POST['kakao_citizen_num']) ? (string)$_POST['kakao_citizen_num'] : '0';
    $kGeneral = isset($_POST['kakao_general_num']) ? (string)$_POST['kakao_general_num'] : (string)$adult;
    $kMulti = isset($_POST['kakao_mulitcitizen_num']) ? (string)$_POST['kakao_mulitcitizen_num'] : '0';
    $kFresh = isset($_POST['kakao_fresh_num']) ? (string)$_POST['kakao_fresh_num'] : (string)$teen;
    $vars = [
      '#{res-name}' => (string)$kakaoResName,
      '#{res-date}' => (string)$kakaoResDate,
      '#{res-nums}' => (string)$kakaoResNums,
      '#{res-phone}' => (string)$kakaoResPhone,
      '#{child-num}' => (string)$kChild,
      '#{citizen-num}' => (string)$kCitizen,
      '#{general-num}' => (string)$kGeneral,
      '#{mulitcitizen-num}' => (string)$kMulti,
      '#{fresh-num}' => (string)$kFresh,
      '#{free-num}' => (string)$free,
    ];
    $notifier = new NotificationService();
    $notifier->sendReservationKakao($phone, $vars);
  } catch (\Throwable $e) { /* ignore */ }
  echo json_encode(['success'=>true,'id'=>$newId,'total_amount'=>$amount]);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
