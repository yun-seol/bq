<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }
// Admin session for actor info
if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }
$actorAdminId = $_SESSION['admin_user']['id'] ?? null;

function isWinterSeasonYM(int $month): bool {
  return ($month === 11 || $month === 12 || $month === 1 || $month === 2);
}

// Input
$raw = file_get_contents('php://input');
$input = $raw ? (json_decode($raw, true) ?: []) : $_POST;
$startYear = isset($input['start_year']) ? (int)$input['start_year'] : (int)date('Y');
$years = isset($input['years']) ? max(1, min(20, (int)$input['years'])) : 1; // cap 20
$defaultCap = isset($input['default_capacity']) ? max(0, (int)$input['default_capacity']) : 200;

try {
  // Weekly closed map
  $weekly = [];
  $stW = $pdo->query('SELECT weekday, is_closed FROM group_reservation_weekly_closed');
  foreach(($stW->fetchAll(PDO::FETCH_ASSOC)?:[]) as $r){ $weekly[(int)$r['weekday']] = (int)$r['is_closed']; }

  $inserted = 0; $skipped = 0; $datesProcessed = 0;

  // Helper: is holiday date
  $isHoliday = function($y, $m, $d) use ($pdo){
    $ds = sprintf('%04d-%02d-%02d', $y, $m, $d);
    $st = $pdo->prepare('SELECT title FROM group_reservation_holidays WHERE holiday_date = ? LIMIT 1');
    $st->execute([$ds]);
    $title = $st->fetchColumn();
    if ($title === false) return false;
    $t = trim((string)$title);
    if ($t !== '' && strpos($t, '정기휴무') === 0) return false;
    return true;
  };

  for ($y = $startYear; $y < $startYear + $years; $y++) {
    for ($m = 1; $m <= 12; $m++) {
      $days = (int)date('t', strtotime(sprintf('%04d-%02d-01', $y, $m)));
      for ($d = 1; $d <= $days; $d++) {
        $wd = (int)date('w', strtotime(sprintf('%04d-%02d-%02d', $y, $m, $d))); // 0..6
        // Skip weekly closed
        if (!empty($weekly[$wd])) { $skipped++; continue; }
        // Skip holidays
        if ($isHoliday($y,$m,$d)) { $skipped++; continue; }
        // Tuesday substitute if Monday weekly-closed and Monday is holiday
        if ($wd === 2) {
          $monTs = strtotime(sprintf('%04d-%02d-%02d', $y, $m, $d).' -1 day');
          $monY = (int)date('Y', $monTs); $monM = (int)date('m', $monTs); $monD = (int)date('d', $monTs);
          if (!empty($weekly[1]) && $isHoliday($monY,$monM,$monD)) { $skipped++; continue; }
        }

        $dateStr = sprintf('%04d-%02d-%02d', $y, $m, $d);
        $datesProcessed++;

        $ins = $pdo->prepare('INSERT IGNORE INTO group_reservation_timeslots (reserved_date, slot_code, start_time, end_time, slot_label, capacity, reserved_count, note) VALUES (?,?,?,?,?,?,0,NULL)');
        $idx = 0;
        for ($h = 9; $h < 17; $h++) {
          if (isWinterSeasonYM($m) && $h === 16) { continue; }
          $st = sprintf('%02d:00', $h);
          $et = sprintf('%02d:00', $h + 1);
          $code = sprintf('%02d-%02d', $h, $h + 1);
          $label = (string)($idx + 1) . '회차';
          $ins->execute([$dateStr, $code, $st, $et, $label, $defaultCap]);
          $inserted += $ins->rowCount();
          $idx++;
        }
      }
    }
  }

  echo json_encode(['success'=>true, 'inserted_rows'=>$inserted, 'skipped'=>$skipped, 'dates_processed'=>$datesProcessed, 'start_year'=>$startYear, 'years'=>$years, 'default_capacity'=>$defaultCap], JSON_UNESCAPED_UNICODE);
  // 감사 로그 기록 (best-effort)
  try {
    $log = $pdo->prepare("INSERT INTO group_reservation_audit_log (action, entity, entity_id, details, actor_ip) VALUES (?,?,?,?,?)");
    $log->execute([
      'timeslots_seed','timeslots','seed',
      json_encode(['start_year'=>$startYear,'years'=>$years,'default_capacity'=>$defaultCap,'inserted_rows'=>$inserted,'skipped'=>$skipped,'dates_processed'=>$datesProcessed,'actor_admin_id'=>$actorAdminId], JSON_UNESCAPED_UNICODE),
      $_SERVER['REMOTE_ADDR'] ?? null
    ]);
  } catch (Throwable $e) { /* ignore */ }
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
