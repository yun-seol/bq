<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }
// Admin session for actor info
if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }
$actorAdminId = $_SESSION['admin_user']['id'] ?? null;

function isWinterSeasonDate(string $dateStr): bool {
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) return false;
  $m = (int)substr($dateStr, 5, 2);
  return ($m === 11 || $m === 12 || $m === 1 || $m === 2);
}

$input = $_POST;
if (empty($input) && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
  $raw = file_get_contents('php://input');
  $input = json_decode($raw, true) ?: [];
}

$date = isset($input['date']) ? (string)$input['date'] : '';
$slots = isset($input['slots']) && is_array($input['slots']) ? $input['slots'] : [];
if ($date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { echo json_encode(['success'=>false,'message'=>'date(YYYY-MM-DD) 필요']); exit; }

$winter = isWinterSeasonDate($date);

$validCodes = [];
if (!empty($slots)) {
  $isAssoc = array_keys($slots) !== range(0, count($slots) - 1);
  if ($isAssoc) {
    $validCodes = array_keys($slots);
  } else {
    foreach ($slots as $it) {
      $c = trim((string)($it['slot_code'] ?? ''));
      if ($c !== '') $validCodes[] = $c;
    }
  }
}

if ($winter && !empty($validCodes)) {
  $validCodes = array_values(array_filter($validCodes, function($c){ return trim((string)$c) !== '16-17'; }));
}

try {
  $pdo->beginTransaction();

  if ($winter) {
    $disable = $pdo->prepare("UPDATE group_reservation_timeslots SET capacity = reserved_count WHERE reserved_date = ? AND slot_code = '16-17'");
    $disable->execute([$date]);
  }

  // 현재 데이터 조회 (정원 하향 방지 및 감사 로그용)
  $curStmt = $pdo->prepare("SELECT slot_code, capacity, reserved_count, note FROM group_reservation_timeslots WHERE reserved_date = ?");
  $curStmt->execute([$date]);
  $curRows = $curStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
  $reservedMap = []; $beforeMap = [];
  foreach ($curRows as $r) {
    $reservedMap[$r['slot_code']] = (int)$r['reserved_count'];
    $beforeMap[$r['slot_code']] = ['capacity'=>(int)$r['capacity'],'note'=>$r['note']];
  }

  // 사전 검증: 예약 인원보다 작은 정원 저장을 차단
  $violations = [];
  foreach ($validCodes as $code) {
    $rowIn = $slots[$code] ?? null;
    if ($rowIn === null && is_array($slots)) {
      foreach ($slots as $it) {
        if (isset($it['slot_code']) && (string)$it['slot_code'] === (string)$code) { $rowIn = $it; break; }
      }
    }
    $newCap = max(0, (int)(is_array($rowIn) ? ($rowIn['capacity'] ?? 0) : 0));
    $used = (int)($reservedMap[$code] ?? 0);
    if ($newCap < $used) { $violations[] = $code; }
  }
  if (!empty($violations)) {
    $pdo->rollBack();
    echo json_encode(['success'=>false,'message'=>'예약 인원이 있는 회차의 정원은 줄일 수 없습니다: '.implode(', ', $violations)]);
    exit;
  }

  $stmtUp = $pdo->prepare("INSERT INTO group_reservation_timeslots (reserved_date, slot_code, capacity, note) VALUES (?,?,?,?)
    ON DUPLICATE KEY UPDATE capacity=VALUES(capacity), note=VALUES(note)");
  $changes = [];
  foreach ($validCodes as $code) {
    $rowIn = $slots[$code] ?? null;
    if ($rowIn === null && is_array($slots)) {
      foreach ($slots as $it) {
        if (isset($it['slot_code']) && (string)$it['slot_code'] === (string)$code) { $rowIn = $it; break; }
      }
    }
    $cap = (int)(is_array($rowIn) ? ($rowIn['capacity'] ?? 0) : 0);
    $note = (is_array($rowIn) && array_key_exists('note', $rowIn)) ? (string)$rowIn['note'] : null;
    $stmtUp->execute([$date, $code, max(0,$cap), $note]);
    $before = $beforeMap[$code] ?? ['capacity'=>null,'note'=>null];
    $changes[$code] = ['before'=>$before, 'after'=>['capacity'=>max(0,$cap),'note'=>$note]];
  }
  // 감사 로그 기록
  try {
    $log = $pdo->prepare("INSERT INTO group_reservation_audit_log (action, entity, entity_id, details, actor_ip) VALUES (?,?,?,?,?)");
    $log->execute([
      'timeslots_save', 'timeslots', $date,
      json_encode(['date'=>$date,'changes'=>$changes,'actor_admin_id'=>$actorAdminId], JSON_UNESCAPED_UNICODE),
      $_SERVER['REMOTE_ADDR'] ?? null
    ]);
  } catch (Throwable $e) { /* ignore logging error */ }

  $pdo->commit();
  echo json_encode(['success'=>true]);
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
