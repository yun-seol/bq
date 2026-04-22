<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/Database.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'error'=>'db_failed']); exit; }

$startYear = isset($_GET['start']) ? (int)$_GET['start'] : (int)date('Y');
$years = isset($_GET['years']) ? max(1, min(20, (int)$_GET['years'])) : 10;

try {
  // Set weekly closed to Monday only (0..6, Monday=1)
  $pdo->beginTransaction();
  $pdo->exec('DELETE FROM group_reservation_weekly_closed');
  $insW = $pdo->prepare('INSERT INTO group_reservation_weekly_closed (weekday, is_closed) VALUES (?, ?)');
  for ($i=0; $i<=6; $i++) { $insW->execute([$i, $i===1 ? 1 : 0]); }
  $pdo->commit();

  $inserted = 0; $yearsDone = 0;

  for ($y = $startYear; $y < $startYear + $years; $y++) {
    // Replace holidays for the year with all Mondays
    $pdo->beginTransaction();
    $del = $pdo->prepare('DELETE FROM group_reservation_holidays WHERE YEAR(holiday_date) = ?');
    $del->execute([$y]);
    $ins = $pdo->prepare('INSERT INTO group_reservation_holidays (holiday_date, title, created_at) VALUES (?, ?, NOW())');

    $start = strtotime(sprintf('%04d-01-01', $y));
    $end = strtotime(sprintf('%04d-12-31', $y));
    for ($ts=$start; $ts <= $end; $ts = strtotime('+1 day', $ts)){
      if ((int)date('w', $ts) === 1){
        $d = date('Y-m-d', $ts);
        $ins->execute([$d, '월요일 정기휴무']);
        $inserted += $ins->rowCount();
      }
    }
    $pdo->commit();
    $yearsDone++;
  }

  echo json_encode(['success'=>true, 'start_year'=>$startYear, 'years'=>$years, 'inserted'=>$inserted, 'years_done'=>$yearsDone], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
