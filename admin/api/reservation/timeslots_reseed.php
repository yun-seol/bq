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

$raw = file_get_contents('php://input');
$input = $raw ? (json_decode($raw, true) ?: []) : $_POST;
$startDate = isset($input['start_date']) ? (string)$input['start_date'] : '';
if ($startDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
  $startDate = date('Y-m-d', strtotime('+1 day'));
}
$tpl = isset($input['slots_template']) && is_array($input['slots_template']) ? $input['slots_template'] : [];
if (empty($tpl)) { echo json_encode(['success'=>false,'message'=>'slots_template 필요']); exit; }
// Optional end date and no-end flag
$endDateInput = isset($input['end_date']) ? (string)$input['end_date'] : '';
$noEnd = !empty($input['no_end']);

try {
  // ensure schema
  try { @file_get_contents('/admin/api/reservation/ensure_schema.php'); } catch (Throwable $e) {}

  // figure last date existing in timeslots and compute end date
  $maxDate = $pdo->query("SELECT MAX(reserved_date) FROM group_reservation_timeslots")->fetchColumn();
  if (!$maxDate) { echo json_encode(['success'=>false,'message'=>'대상 데이터가 없습니다(회차 데이터 미존재).']); exit; }
  if ($startDate > $maxDate) { echo json_encode(['success'=>false,'message'=>'시작일이 데이터 범위를 초과합니다.']); exit; }

  // Determine end date
  $endDate = $maxDate;
  if (!$noEnd && $endDateInput && preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDateInput)) {
    if ($endDateInput < $startDate) { echo json_encode(['success'=>false,'message'=>'종료일이 시작일보다 빠를 수 없습니다.']); exit; }
    $endDate = ($endDateInput < $maxDate) ? $endDateInput : $maxDate;
  }

  // Preload dates having reservations within range (skip for safety)
  $hasResSet = [];
  $stRes = $pdo->prepare('SELECT DISTINCT reserved_date FROM group_reservations WHERE reserved_date BETWEEN ? AND ?');
  $stRes->execute([$startDate, $endDate]);
  foreach(($stRes->fetchAll(PDO::FETCH_COLUMN)?:[]) as $dt){ $hasResSet[$dt] = true; }

  // iterate dates (startDate ~ endDate)
  $cur = strtotime($startDate);
  $end = strtotime($endDate);
  $processed = 0; $deleted = 0; $inserted = 0; $skipped = 0; $skippedDates = [];

  while ($cur !== false && $cur <= $end) {
    $dateStr = date('Y-m-d', $cur);
    $winter = isWinterSeasonDate($dateStr);
    // if reservations exist for that date, skip (보존)
    if (!empty($hasResSet[$dateStr])) {
      if ($winter) {
        try {
          $pdo->beginTransaction();
          $disable = $pdo->prepare("UPDATE group_reservation_timeslots SET capacity = reserved_count WHERE reserved_date = ? AND (slot_code = '16-17' OR (start_time LIKE '16:%' AND end_time LIKE '17:%'))");
          $disable->execute([$dateStr]);
          $pdo->commit();
        } catch (Throwable $e) {
          if ($pdo->inTransaction()) $pdo->rollBack();
        }
      }
      $skipped++; $skippedDates[]=['date'=>$dateStr,'reason'=>'has_reservations'];
      $cur = strtotime('+1 day', $cur);
      continue;
    }

    // reseed for the date
    $pdo->beginTransaction();
    $del = $pdo->prepare('DELETE FROM group_reservation_timeslots WHERE reserved_date = ?');
    $del->execute([$dateStr]);
    $deleted += $del->rowCount();

    $ins = $pdo->prepare('INSERT INTO group_reservation_timeslots (reserved_date, slot_code, start_time, end_time, slot_label, capacity, reserved_count, note) VALUES (?,?,?,?,?,?,0,NULL)');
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
      $ins->execute([$dateStr, $code, $st, $et, $lb, $cap]);
      $inserted += $ins->rowCount();
    }
    $pdo->commit();

    $processed++;
    $cur = strtotime('+1 day', $cur);
  }

  echo json_encode(['success'=>true,'start_date'=>$startDate,'end_date'=>$endDate,'last_date'=>$maxDate,'processed_dates'=>$processed,'deleted_rows'=>$deleted,'inserted_rows'=>$inserted,'skipped_dates'=>$skipped,'skips'=>$skippedDates], JSON_UNESCAPED_UNICODE);
  // 감사 로그 기록 (best-effort)
  try {
    $log = $pdo->prepare("INSERT INTO group_reservation_audit_log (action, entity, entity_id, details, actor_ip) VALUES (?,?,?,?,?)");
    $log->execute([
      'timeslots_reseed','timeslots',$startDate,
      json_encode(['start_date'=>$startDate,'end_date'=>$endDate,'last_date'=>$maxDate,'no_end'=>$noEnd,'processed_dates'=>$processed,'deleted_rows'=>$deleted,'inserted_rows'=>$inserted,'skipped'=>$skipped,'skips'=>$skippedDates,'actor_admin_id'=>$actorAdminId], JSON_UNESCAPED_UNICODE),
      $_SERVER['REMOTE_ADDR'] ?? null
    ]);
  } catch (Throwable $e) { /* ignore */ }
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
