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

$start = isset($input['start_date']) ? (string)$input['start_date'] : (string)($_GET['start_date'] ?? '');
$end   = isset($input['end_date']) ? (string)$input['end_date'] : (string)($_GET['end_date'] ?? '');
$dryRun = isset($input['dry_run']) ? (int)$input['dry_run'] : (int)($_GET['dry_run'] ?? 1);
$dryRun = ($dryRun === 0) ? 0 : 1;

$idsRaw = isset($input['ids']) ? $input['ids'] : ($_GET['ids'] ?? '');

$validDate = function(string $ds): bool {
  return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $ds);
};

try {
  $ids = [];
  if (is_array($idsRaw)) {
    foreach ($idsRaw as $v) { $n = (int)$v; if ($n > 0) $ids[] = $n; }
  } else {
    $s = trim((string)$idsRaw);
    if ($s !== '') {
      foreach (preg_split('/[^0-9]+/', $s) as $p) { $n = (int)$p; if ($n > 0) $ids[] = $n; }
    }
  }
  $ids = array_values(array_unique($ids));

  $tsRows = [];
  $changes = [];
  $missingTimeslots = [];
  $notFoundIds = [];

  if (!empty($ids)) {
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $stResv = $pdo->prepare("SELECT id, reserved_date, slot_code FROM group_reservations WHERE id IN ($ph)");
    $stResv->execute($ids);
    $rows = $stResv->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $found = [];
    $pairs = [];
    foreach ($rows as $r) {
      $rid = (int)($r['id'] ?? 0);
      $found[$rid] = true;
      $d = (string)($r['reserved_date'] ?? '');
      $c = (string)($r['slot_code'] ?? '');
      if ($d !== '' && $c !== '') { $pairs[] = [$d, $c]; }
    }
    foreach ($ids as $rid) { if (empty($found[$rid])) $notFoundIds[] = $rid; }

    if (empty($pairs)) { echo json_encode(['success'=>false,'message'=>'대상 예약의 reserved_date/slot_code 정보를 찾지 못했습니다.','not_found_ids'=>$notFoundIds]); exit; }

    // Build OR conditions for (reserved_date,slot_code)
    $pairConds = [];
    $pairParams = [];
    $pairKeySet = [];
    foreach ($pairs as $p) {
      $k = $p[0].'|'.$p[1];
      if (isset($pairKeySet[$k])) continue;
      $pairKeySet[$k] = true;
      $pairConds[] = '(reserved_date = ? AND slot_code = ?)';
      $pairParams[] = $p[0];
      $pairParams[] = $p[1];
    }

    $sumSql = "SELECT reserved_date, slot_code, SUM(people_count) AS cnt
              FROM group_reservations
              WHERE status <> 'cancelled' AND (".implode(' OR ', $pairConds).")
              GROUP BY reserved_date, slot_code";
    $sumStmt = $pdo->prepare($sumSql);
    $sumStmt->execute($pairParams);
    $sumRows = $sumStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $sumMap = [];
    foreach ($sumRows as $r) {
      $d = (string)($r['reserved_date'] ?? '');
      $c = (string)($r['slot_code'] ?? '');
      if ($d === '' || $c === '') continue;
      $sumMap[$d.'|'.$c] = (int)($r['cnt'] ?? 0);
    }

    $tsSql = "SELECT reserved_date, slot_code, reserved_count
              FROM group_reservation_timeslots
              WHERE ".implode(' OR ', $pairConds);
    $tsStmt = $pdo->prepare($tsSql);
    $tsStmt->execute($pairParams);
    $tsRows = $tsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $tsMap = [];
    foreach ($tsRows as $r) {
      $d = (string)($r['reserved_date'] ?? '');
      $c = (string)($r['slot_code'] ?? '');
      $tsMap[$d.'|'.$c] = (int)($r['reserved_count'] ?? 0);
    }

    foreach (array_keys($pairKeySet) as $k) {
      [$d,$c] = explode('|', $k, 2);
      if (!array_key_exists($k, $tsMap)) {
        $missingTimeslots[] = ['reserved_date'=>$d,'slot_code'=>$c];
        continue;
      }
      $old = (int)$tsMap[$k];
      $new = (int)($sumMap[$k] ?? 0);
      if ($old !== $new) {
        $changes[] = ['reserved_date'=>$d,'slot_code'=>$c,'before'=>$old,'after'=>$new,'diff'=>($new-$old)];
      }
    }
  } else {
    if ($start !== '' && !$validDate($start)) { echo json_encode(['success'=>false,'message'=>'start_date(YYYY-MM-DD) 형식 오류']); exit; }
    if ($end !== '' && !$validDate($end)) { echo json_encode(['success'=>false,'message'=>'end_date(YYYY-MM-DD) 형식 오류']); exit; }

    if ($start === '' || $end === '') {
      $minMax = $pdo->query("SELECT MIN(reserved_date) AS mn, MAX(reserved_date) AS mx FROM group_reservation_timeslots")->fetch(PDO::FETCH_ASSOC) ?: [];
      $mn = (string)($minMax['mn'] ?? '');
      $mx = (string)($minMax['mx'] ?? '');
      if ($mn === '' || $mx === '') {
        echo json_encode(['success'=>false,'message'=>'회차 데이터가 없습니다.']);
        exit;
      }
      if ($start === '') $start = $mn;
      if ($end === '') $end = $mx;
    }

    if ($start > $end) { echo json_encode(['success'=>false,'message'=>'start_date가 end_date보다 클 수 없습니다.']); exit; }

    // 1) Load computed reserved sums (non-cancelled only)
    $sumStmt = $pdo->prepare("SELECT reserved_date, slot_code, SUM(people_count) AS cnt
                              FROM group_reservations
                              WHERE reserved_date BETWEEN ? AND ?
                                AND status <> 'cancelled'
                              GROUP BY reserved_date, slot_code");
    $sumStmt->execute([$start, $end]);
    $sumRows = $sumStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $sumMap = [];
    foreach ($sumRows as $r) {
      $d = (string)($r['reserved_date'] ?? '');
      $c = (string)($r['slot_code'] ?? '');
      if ($d === '' || $c === '') continue;
      $sumMap[$d.'|'.$c] = (int)($r['cnt'] ?? 0);
    }

    // 2) Compare with timeslots
    $tsStmt = $pdo->prepare("SELECT reserved_date, slot_code, reserved_count FROM group_reservation_timeslots WHERE reserved_date BETWEEN ? AND ?");
    $tsStmt->execute([$start, $end]);
    $tsRows = $tsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    foreach ($tsRows as $r) {
      $d = (string)($r['reserved_date'] ?? '');
      $c = (string)($r['slot_code'] ?? '');
      if ($d === '' || $c === '') continue;
      $old = (int)($r['reserved_count'] ?? 0);
      $new = (int)($sumMap[$d.'|'.$c] ?? 0);
      if ($old !== $new) {
        $changes[] = ['reserved_date'=>$d,'slot_code'=>$c,'before'=>$old,'after'=>$new,'diff'=>($new-$old)];
      }
    }
  }

  if ($dryRun) {
    echo json_encode([
      'success'=>true,
      'dry_run'=>true,
      'start_date'=>$start,
      'end_date'=>$end,
      'ids'=>$ids,
      'not_found_ids'=>$notFoundIds,
      'missing_timeslots'=>$missingTimeslots,
      'total_timeslots'=>count($tsRows),
      'changed_rows'=>count($changes),
      'changes'=>array_slice($changes, 0, 300)
    ], JSON_UNESCAPED_UNICODE);
    exit;
  }

  $pdo->beginTransaction();
  $upd = $pdo->prepare("UPDATE group_reservation_timeslots SET reserved_count = ? WHERE reserved_date = ? AND slot_code = ?");
  $applied = 0;
  foreach ($changes as $ch) {
    $upd->execute([(int)$ch['after'], (string)$ch['reserved_date'], (string)$ch['slot_code']]);
    $applied += $upd->rowCount();
  }
  $pdo->commit();

  // Audit log best-effort
  try {
    $log = $pdo->prepare('INSERT INTO group_reservation_audit_log (action, entity, entity_id, details, actor_ip) VALUES (?,?,?,?,?)');
    $log->execute([
      'reserved_count_recalc','timeslots', $start.'~'.$end,
      json_encode(['start_date'=>$start,'end_date'=>$end,'changed_rows'=>count($changes),'applied_rows'=>$applied,'actor_admin_id'=>$actorAdminId], JSON_UNESCAPED_UNICODE),
      $_SERVER['REMOTE_ADDR'] ?? null
    ]);
  } catch (Throwable $e) { }

  echo json_encode([
    'success'=>true,
    'dry_run'=>false,
    'start_date'=>$start,
    'end_date'=>$end,
    'ids'=>$ids,
    'not_found_ids'=>$notFoundIds,
    'missing_timeslots'=>$missingTimeslots,
    'total_timeslots'=>count($tsRows),
    'changed_rows'=>count($changes),
    'applied_rows'=>$applied,
    'changes'=>array_slice($changes, 0, 300)
  ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
