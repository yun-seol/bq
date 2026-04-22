<?php
require_once __DIR__ . '/../../../config/config.php';
require_once __DIR__ . '/../../../config/Database.php';

header('Content-Type: application/json; charset=utf-8');

if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }
// Basic admin auth (best-effort)
if (isset($requireAdminAuth) && $requireAdminAuth === true) {
  if (empty($_SESSION['admin_user'])) { echo json_encode(['success'=>false,'error'=>'unauthorized']); exit; }
}

if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') === false) {
  echo json_encode(['success'=>false,'error'=>'content-type must be application/json']);
  exit;
}

$raw = file_get_contents('php://input');
$body = json_decode($raw, true) ?: [];
$year = isset($body['year']) ? (int)$body['year'] : 0;
$items = isset($body['items']) && is_array($body['items']) ? $body['items'] : [];
$replace = !empty($body['replace']); // if true, clear existing public holidays for the year

if ($year < 2000 || $year > 2100) { echo json_encode(['success'=>false,'error'=>'invalid year']); exit; }

try {
  $pdo = Database::getInstance()->getConnection();
  $pdo->beginTransaction();

  if ($replace) {
    $del = $pdo->prepare('DELETE FROM group_reservation_public_holidays WHERE year = ?');
    $del->execute([$year]);
  }

  $ins = $pdo->prepare('INSERT IGNORE INTO group_reservation_public_holidays (year, holiday_date, name) VALUES (?,?,?)');
  $count = 0;
  foreach ($items as $dateStr => $labels) {
    if (!is_string($dateStr) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) continue;
    $name = null;
    if (is_array($labels)) { $name = implode(', ', array_map('strval', $labels)); }
    else if (is_string($labels)) { $name = $labels; }
    $ins->execute([$year, $dateStr, $name]);
    $count += (int)$ins->rowCount();
  }

  // Load settings (defaults if absent)
  $stSet = $pdo->prepare('SELECT use_holidays, weekly, temporary, exclude FROM group_reservation_holiday_settings WHERE year = ?');
  $stSet->execute([$year]);
  $row = $stSet->fetch(PDO::FETCH_ASSOC) ?: null;
  $use = $row ? ((int)$row['use_holidays'] === 1) : true;
  $weekly = $row && !empty($row['weekly']) ? (json_decode($row['weekly'], true) ?: []) : [1]; // default Monday
  $temporary = $row && !empty($row['temporary']) ? (json_decode($row['temporary'], true) ?: []) : [];
  $exclude = $row && !empty($row['exclude']) ? (json_decode($row['exclude'], true) ?: []) : [];

  // Compute effective closures for the year
  $set = [];
  $add = function($d) use (&$set){ if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) $set[$d] = true; };

  // Public holidays
  if ($use) {
    $stPH = $pdo->prepare('SELECT holiday_date FROM group_reservation_public_holidays WHERE year = ?');
    $stPH->execute([$year]);
    foreach (($stPH->fetchAll(PDO::FETCH_COLUMN) ?: []) as $d) { $add($d); }
  }

  // Weekly closed
  if (!empty($weekly)) {
    $start = strtotime(sprintf('%04d-01-01', $year));
    $end = strtotime(sprintf('%04d-12-31', $year));
    for ($ts = $start; $ts <= $end; $ts = strtotime('+1 day', $ts)) {
      $wd = (int)date('w', $ts);
      if (in_array($wd, $weekly, true)) { $add(date('Y-m-d', $ts)); }
    }
  }

  // Tuesday substitute when Monday is public holiday and Monday is weekly closed
  if ($use && in_array(1, $weekly, true)) {
    $stMon = $pdo->prepare('SELECT holiday_date FROM group_reservation_public_holidays WHERE year = ?');
    $stMon->execute([$year]);
    foreach (($stMon->fetchAll(PDO::FETCH_COLUMN) ?: []) as $d) {
      if ((int)date('w', strtotime($d)) === 1) { $add(date('Y-m-d', strtotime($d.' +1 day'))); }
    }
  }

  // Temporary closures
  foreach ($temporary as $d) { $add($d); }
  // Exclude dates
  foreach ($exclude as $d) { unset($set[$d]); }

  ksort($set);
  // Replace closures for the year in group_reservation_holidays
  $delEff = $pdo->prepare('DELETE FROM group_reservation_holidays WHERE YEAR(holiday_date) = ?');
  $delEff->execute([$year]);
  if (!empty($set)) {
    $insEff = $pdo->prepare('INSERT INTO group_reservation_holidays (holiday_date, title, created_at) VALUES (?, NULL, NOW())');
    foreach (array_keys($set) as $d) { $insEff->execute([$d]); }
  }

  $pdo->commit();
  echo json_encode(['success'=>true, 'imported'=>$count, 'year'=>$year, 'effective_count'=>count($set)]);
} catch (Throwable $e) {
  if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) { $pdo->rollBack(); }
  echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
