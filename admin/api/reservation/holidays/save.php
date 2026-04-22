<?php
// Holidays SAVE API (DB 기반)
// Body: JSON { year, use_holidays:bool, weekly:[0-6], temporary:["YYYY-MM-DD"], exclude:["YYYY-MM-DD"] }

require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/Database.php';

header('Content-Type: application/json; charset=utf-8');

if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }

// Basic auth check
if (isset($requireAdminAuth) && $requireAdminAuth === true) {
  if (empty($_SESSION['admin_user'])) { echo json_encode(['success'=>false,'error'=>'unauthorized']); exit; }
}

if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') === false) {
  echo json_encode(['success'=>false,'error'=>'content-type must be application/json']);
  exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true) ?: [];
$year = isset($data['year']) ? (int)$data['year'] : (int)date('Y');
if ($year < 2000 || $year > 2100) { echo json_encode(['success'=>false,'error'=>'invalid year']); exit; }

$use = !empty($data['use_holidays']); // 호환성 위해 받지만 저장 로직에는 사용하지 않음
$weekly = array_values(array_unique(array_map('intval', $data['weekly'] ?? [])));
// 정책: 월요일(1)만 허용. 다른 요일은 무시
$weekly = array_values(array_intersect($weekly, [1]));
$temporary = array_values(array_unique(array_map('strval', $data['temporary'] ?? [])));
$exclude = array_values(array_unique(array_map('strval', $data['exclude'] ?? [])));
// 선택적으로 직접 날짜 목록을 받을 수 있음: dates: ["YYYY-MM-DD", ...]
$directDates = array_values(array_unique(array_map('strval', $data['dates'] ?? [])));

// validate date strings (YYYY-MM-DD)
$validDate = function($s){ return is_string($s) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $s); };
$temporary = array_values(array_filter($temporary, $validDate));
$exclude = array_values(array_filter($exclude, $validDate));
$directDates = array_values(array_filter($directDates, $validDate));

try {
  $pdo = Database::getInstance()->getConnection();

  // Build effective set starting from current DB entries for that year
  $set = [];
  $add = function($d) use (&$set, $validDate, $year){ if ($validDate($d) && substr($d,0,4) === strval($year)) { $set[$d] = true; } };

  // Seed from direct dates if provided; otherwise seed from current DB rows
  if (!empty($directDates)) {
    foreach ($directDates as $d) { $add($d); }
  } else {
    $cur = $pdo->prepare('SELECT holiday_date FROM group_reservation_holidays WHERE YEAR(holiday_date) = ?');
    $cur->execute([$year]);
    foreach (($cur->fetchAll(PDO::FETCH_COLUMN) ?: []) as $d) { $add($d); }

    // Weekly additions (e.g., Mondays)
    if (!empty($weekly)){
      $start = strtotime(sprintf('%04d-01-01', $year));
      $end = strtotime(sprintf('%04d-12-31', $year));
      for ($ts=$start; $ts <= $end; $ts = strtotime('+1 day', $ts)){
        $wd = (int)date('w', $ts);
        if (in_array($wd, $weekly, true)) { $add(date('Y-m-d', $ts)); }
      }
    }

    // Temporary additions
    foreach ($temporary as $d) { $add($d); }

    // Exclude removals
    foreach ($exclude as $d) { unset($set[$d]); }
  }

  ksort($set);
  $effective = array_keys($set);

  $pdo->beginTransaction();

  // Optional: Sync weekly_closed map if weekly provided (best-effort)
  if (isset($data['weekly'])) {
    $pdo->exec('DELETE FROM group_reservation_weekly_closed');
    $insW = $pdo->prepare('INSERT INTO group_reservation_weekly_closed (weekday, is_closed) VALUES (?, ?)');
    for ($i=0; $i<=6; $i++) { $insW->execute([$i, in_array($i, $weekly, true) ? 1 : 0]); }
  }

  // Replace effective holidays for that year
  $del = $pdo->prepare('DELETE FROM group_reservation_holidays WHERE YEAR(holiday_date) = ?');
  $del->execute([$year]);
  if (!empty($effective)){
    $ins = $pdo->prepare('INSERT INTO group_reservation_holidays (holiday_date, title, created_at) VALUES (?, NULL, NOW())');
    foreach ($effective as $d) { $ins->execute([$d]); }
  }

  $pdo->commit();
  echo json_encode(['success'=>true]);
} catch (Throwable $e) {
  if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) { $pdo->rollBack(); }
  echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}

// ---- helpers ----
function ensure_public_holidays(PDO $pdo, int $year): void {
  $cnt = (int)$pdo->query("SELECT COUNT(*) FROM group_reservation_public_holidays WHERE year=".$year)->fetchColumn();
  if ($cnt > 0) return;
  try {
    $url = 'https://date.nager.at/api/v3/PublicHolidays/'.$year.'/KR';
    $ctx = stream_context_create(['http'=>['timeout'=>5]]);
    $json = @file_get_contents($url, false, $ctx);
    if ($json) {
      $arr = json_decode($json, true) ?: [];
      $ins = $pdo->prepare('INSERT IGNORE INTO group_reservation_public_holidays (year, holiday_date, name) VALUES (?,?,?)');
      foreach ($arr as $row) { if (!empty($row['date'])) { $ins->execute([$year, $row['date'], $row['localName'] ?? ($row['name'] ?? null)]); } }
    }
  } catch (Throwable $e) { /* ignore */ }
}
