<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }
if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }
$actorAdminId = $_SESSION['admin_user']['id'] ?? null;

function isWinterSeasonDate(string $dateStr): bool {
  if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) return false;
  $m = (int)substr($dateStr, 5, 2);
  return ($m === 11 || $m === 12 || $m === 1 || $m === 2);
}

$raw = file_get_contents('php://input');
$input = $raw ? (json_decode($raw, true) ?: []) : $_POST;
$startDate = isset($input['start_date']) ? (string)$input['start_date'] : '';
if ($startDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
  $startDate = date('Y-m-d', strtotime('+1 day'));
}
$tpl = isset($input['slots_template']) && is_array($input['slots_template']) ? $input['slots_template'] : [];
if (empty($tpl)) { echo json_encode(['success'=>false,'message'=>'slots_template 필요']); exit; }

try {
  // Ensure schema best-effort
  try { @file_get_contents('/admin/api/reservation/ensure_schema.php'); } catch (Throwable $e) {}

  // Load weekly closed map
  $weekly = [];
  $stW = $pdo->query('SELECT weekday, is_closed FROM group_reservation_weekly_closed');
  foreach(($stW->fetchAll(PDO::FETCH_ASSOC)?:[]) as $r){ $weekly[(int)$r['weekday']] = (int)$r['is_closed']; }

  // Helper: is holiday
  $isHoliday = function(string $ds) use ($pdo): bool {
    $st = $pdo->prepare('SELECT title FROM group_reservation_holidays WHERE holiday_date = ? LIMIT 1');
    $st->execute([$ds]);
    $title = $st->fetchColumn();
    if ($title === false) return false;
    $t = trim((string)$title);
    if ($t !== '' && strpos($t, '정기휴무') === 0) return false;
    return true;
  };

  $sdTs = strtotime($startDate);
  // End date = startDate + 1 year - 1 day (avoid heavy 10y batch)
  $endTs = strtotime(date('Y-m-d', strtotime('+1 year', $sdTs)).' -1 day');

  $processed = 0; $deleted = 0; $inserted = 0; $skipped = 0; $skips = []; $updated = 0;

  // Preload dates having reservations within range (skip for safety)
  $stRes = $pdo->prepare('SELECT DISTINCT reserved_date FROM group_reservations WHERE reserved_date BETWEEN ? AND ?');
  $stRes->execute([date('Y-m-d',$sdTs), date('Y-m-d',$endTs)]);
  $hasRes = [];
  foreach(($stRes->fetchAll(PDO::FETCH_COLUMN)?:[]) as $d){ $hasRes[$d] = true; }

  // Prepare statements
  $delStmt = $pdo->prepare('DELETE FROM group_reservation_timeslots WHERE reserved_date = ?');
  $insStmt = $pdo->prepare('INSERT INTO group_reservation_timeslots (reserved_date, slot_code, start_time, end_time, slot_label, capacity, reserved_count, note) VALUES (?,?,?,?,?,?,0,NULL)');
  // For dates having existing reservations, update only capacities (do not delete)
  $updCapStmt = $pdo->prepare('UPDATE group_reservation_timeslots SET capacity = GREATEST(?, reserved_count) WHERE reserved_date = ? AND slot_code = ?');
  $disableWinterSlotStmt = $pdo->prepare("UPDATE group_reservation_timeslots SET capacity = reserved_count WHERE reserved_date = ? AND (slot_code = '16-17' OR (start_time LIKE '16:%' AND end_time LIKE '17:%'))");

  for ($ts = $sdTs; $ts !== false && $ts <= $endTs; $ts = strtotime('+1 day', $ts)) {
    $dateStr = date('Y-m-d', $ts);
    $winter = isWinterSeasonDate($dateStr);
    // If reservations exist on that date: update capacities in-place instead of reseeding
    if (!empty($hasRes[$dateStr])) {
      $pdo->beginTransaction();
      if ($winter) {
        $disableWinterSlotStmt->execute([$dateStr]);
      }
      foreach ($tpl as $item) {
        $st  = preg_replace('/[^0-9:]/','', (string)($item['start_time'] ?? ''));
        $et  = preg_replace('/[^0-9:]/','', (string)($item['end_time'] ?? ''));
        $code = trim((string)($item['slot_code'] ?? ''));
        if ($code === '' && $st !== '' && $et !== '') { $code = substr($st,0,2).'-'.substr($et,0,2); }
        if ($code === '') { continue; }
        if ($winter) {
          if ($code === '16-17') { continue; }
          if ($st !== '' && $et !== '' && substr($st, 0, 2) === '16' && substr($et, 0, 2) === '17') { continue; }
        }
        $cap = max(0, (int)($item['capacity'] ?? 0));
        $updCapStmt->execute([$cap, $dateStr, $code]);
      }
      $pdo->commit();
      $updated++;
      $skips[] = ['date'=>$dateStr,'reason'=>'updated_capacity_reserved_date'];
      continue;
    }

    $wd = (int)date('w', $ts); // 0..6
    // Weekly closed (enforce only Monday if configured)
    if (!empty($weekly[$wd])) { $skipped++; $skips[] = ['date'=>$dateStr,'reason'=>'weekly_closed']; continue; }

    // Public holiday
    if ($isHoliday($dateStr)) { $skipped++; $skips[] = ['date'=>$dateStr,'reason'=>'holiday']; continue; }

    // Tuesday substitute if Monday weekly-closed and Monday is holiday
    if ($wd === 2) {
      $mon = date('Y-m-d', strtotime('-1 day', $ts));
      if (!empty($weekly[1]) && $isHoliday($mon)) { $skipped++; $skips[] = ['date'=>$dateStr,'reason'=>'tue_substitute_for_mon_holiday']; continue; }
    }

    $pdo->beginTransaction();
    // Delete and insert fresh
    $delStmt->execute([$dateStr]);
    $deleted += $delStmt->rowCount();

    foreach ($tpl as $item) {
      $code = trim((string)($item['slot_code'] ?? ''));
      $st  = preg_replace('/[^0-9:]/','', (string)($item['start_time'] ?? ''));
      $et  = preg_replace('/[^0-9:]/','', (string)($item['end_time'] ?? ''));
      $lb  = isset($item['slot_label']) ? (string)$item['slot_label'] : null;
      $cap = max(0, (int)($item['capacity'] ?? 0));
      if ($code === '' && $st !== '' && $et !== '') { $code = substr($st,0,2).'-'.substr($et,0,2); }
      if ($code === '' || $st === '' || $et === '') continue;
      if ($winter) {
        if ($code === '16-17') { continue; }
        if (substr($st, 0, 2) === '16' && substr($et, 0, 2) === '17') { continue; }
      }
      $insStmt->execute([$dateStr, $code, $st, $et, $lb, $cap]);
      $inserted += $insStmt->rowCount();
    }
    $pdo->commit();
    $processed++;
  }

  echo json_encode(['success'=>true,'start_date'=>$startDate,'end_date'=>date('Y-m-d',$endTs),'processed_dates'=>$processed,'deleted_rows'=>$deleted,'inserted_rows'=>$inserted,'skipped'=>$skipped,'updated_capacity_dates'=>$updated,'skips'=>$skips], JSON_UNESCAPED_UNICODE);

  // Audit log
  try {
    $log = $pdo->prepare('INSERT INTO group_reservation_audit_log (action, entity, entity_id, details, actor_ip) VALUES (?,?,?,?,?)');
    $log->execute([
      'timeslots_apply_range','timeslots',$startDate,
      json_encode(['start_date'=>$startDate,'end_date'=>date('Y-m-d',$endTs),'processed'=>$processed,'deleted'=>$deleted,'inserted'=>$inserted,'skipped'=>$skipped,'actor_admin_id'=>$actorAdminId], JSON_UNESCAPED_UNICODE),
      $_SERVER['REMOTE_ADDR'] ?? null
    ]);
  } catch (Throwable $e) { /* ignore */ }

} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
