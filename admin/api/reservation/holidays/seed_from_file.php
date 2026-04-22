<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/Database.php';

header('Content-Type: application/json; charset=utf-8');

if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }
if (isset($requireAdminAuth) && $requireAdminAuth === true) {
  if (empty($_SESSION['admin_user'])) { echo json_encode(['success'=>false,'error'=>'unauthorized']); exit; }
}

$year = isset($_GET['year']) ? (int)$_GET['year'] : 0;
$replace = isset($_GET['replace']) ? ((int)$_GET['replace'] === 1) : false;
if ($year < 2000 || $year > 2100) { echo json_encode(['success'=>false,'error'=>'invalid year']); exit; }

$file = __DIR__ . "/../../../data/public_holidays_{$year}.json";
if (!is_file($file)) { echo json_encode(['success'=>false,'error'=>'file not found']); exit; }

try {
  $pdo = Database::getInstance()->getConnection();
  $json = file_get_contents($file);
  $items = json_decode($json, true) ?: [];

  $pdo->beginTransaction();

  if ($replace) {
    $del = $pdo->prepare('DELETE FROM group_reservation_public_holidays WHERE year = ?');
    $del->execute([$year]);
  }

  $ins = $pdo->prepare('INSERT IGNORE INTO group_reservation_public_holidays (year, holiday_date, name) VALUES (?,?,?)');
  $imported = 0;
  foreach ($items as $dateStr => $labels) {
    if (!is_string($dateStr) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) continue;
    $name = null;
    if (is_array($labels)) { $name = implode(', ', array_map('strval', $labels)); }
    else if (is_string($labels)) { $name = $labels; }
    $ins->execute([$year, $dateStr, $name]);
    $imported += (int)$ins->rowCount();
  }

  // Ensure settings for the year (default: use_holidays=true, weekly=[1])
  $stSet = $pdo->prepare('SELECT use_holidays, weekly, temporary, exclude FROM group_reservation_holiday_settings WHERE year = ?');
  $stSet->execute([$year]);
  $row = $stSet->fetch(PDO::FETCH_ASSOC) ?: null;
  if (!$row) {
    $insSet = $pdo->prepare('INSERT INTO group_reservation_holiday_settings (year, use_holidays, weekly, temporary, exclude) VALUES (?,?,?,?,?)');
    $insSet->execute([$year, 1, json_encode([1], JSON_UNESCAPED_UNICODE), json_encode([], JSON_UNESCAPED_UNICODE), json_encode([], JSON_UNESCAPED_UNICODE)]);
    $use = true; $weekly = [1]; $temporary = []; $exclude = [];
  } else {
    $use = ((int)$row['use_holidays'] === 1);
    $weekly = $row && !empty($row['weekly']) ? (json_decode($row['weekly'], true) ?: []) : [];
    $temporary = $row && !empty($row['temporary']) ? (json_decode($row['temporary'], true) ?: []) : [];
    $exclude = $row && !empty($row['exclude']) ? (json_decode($row['exclude'], true) ?: []) : [];
  }

  // Compute effective closures
  $set = [];
  $add = function($d) use (&$set){ if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) $set[$d] = true; };

  if ($use) {
    $stPH = $pdo->prepare('SELECT holiday_date FROM group_reservation_public_holidays WHERE year = ?');
    $stPH->execute([$year]);
    foreach(($stPH->fetchAll(PDO::FETCH_COLUMN)?:[]) as $d){ $add($d); }
  }

  if (!empty($weekly)){
    $start = strtotime(sprintf('%04d-01-01', $year));
    $end = strtotime(sprintf('%04d-12-31', $year));
    for ($ts=$start; $ts <= $end; $ts = strtotime('+1 day', $ts)){
      $wd = (int)date('w', $ts);
      if (in_array($wd, $weekly, true)) { $add(date('Y-m-d', $ts)); }
    }
  }

  if ($use && in_array(1, $weekly, true)){
    $stMonPub = $pdo->prepare('SELECT holiday_date FROM group_reservation_public_holidays WHERE year = ?');
    $stMonPub->execute([$year]);
    foreach(($stMonPub->fetchAll(PDO::FETCH_COLUMN)?:[]) as $d){ if ((int)date('w', strtotime($d)) === 1){ $add(date('Y-m-d', strtotime($d.' +1 day'))); } }
  }

  foreach ($temporary as $d) { $add($d); }
  foreach ($exclude as $d) { unset($set[$d]); }

  ksort($set);

  // Sync weekly_closed map
  $pdo->exec('DELETE FROM group_reservation_weekly_closed');
  $insW = $pdo->prepare('INSERT INTO group_reservation_weekly_closed (weekday, is_closed) VALUES (?, ?)');
  for ($i=0;$i<=6;$i++){ $insW->execute([$i, in_array($i, $weekly, true) ? 1 : 0]); }

  // Replace effective holidays for the year
  $delEff = $pdo->prepare('DELETE FROM group_reservation_holidays WHERE YEAR(holiday_date) = ?');
  $delEff->execute([$year]);
  if (!empty($set)){
    $insEff = $pdo->prepare('INSERT INTO group_reservation_holidays (holiday_date, title, created_at) VALUES (?, NULL, NOW())');
    foreach(array_keys($set) as $d){ $insEff->execute([$d]); }
  }

  $pdo->commit();
  echo json_encode(['success'=>true, 'year'=>$year, 'imported_public'=>$imported, 'effective_count'=>count($set)]);
} catch (Throwable $e) {
  if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) { $pdo->rollBack(); }
  echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
