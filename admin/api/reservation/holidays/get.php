<?php
// Holidays GET API (DB 기반)
// Query: year=YYYY (optional, default: current year)
// Response: { success, year, defaults: ["YYYY-MM-DD", ...], defaults_detail: [{date,name}], settings: { use_holidays, weekly:[], temporary:[], exclude:[] } }

require_once __DIR__ . '/../../../config/Database.php';
require_once __DIR__ . '/../../../config/config.php';

header('Content-Type: application/json; charset=utf-8');

if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }

// Basic auth check (if Auth.php sets $_SESSION['admin_user'])
if (isset($requireAdminAuth) && $requireAdminAuth === true) {
  if (empty($_SESSION['admin_user'])) { echo json_encode(['success'=>false,'error'=>'unauthorized']); exit; }
}

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'error'=>'db_failed']); exit; }

$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
if ($year < 2000 || $year > 2100) { $year = (int)date('Y'); }

// Directly load holidays for the given year from group_reservation_holidays
$defaults = [];
$defaults_detail = [];
$stmt = $pdo->prepare('SELECT holiday_date, title FROM group_reservation_holidays WHERE YEAR(holiday_date) = ? ORDER BY holiday_date');
$stmt->execute([$year]);
foreach (($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) as $r) {
  $d = $r['holiday_date'];
  if ($d) {
    $defaults[] = $d;
    $defaults_detail[] = ['date' => $d, 'name' => $r['title'] ?? ''];
  }
}

// Minimal settings object for UI compatibility (not used for persistence)
$settings = [
  'use_holidays' => true,
  'weekly' => [],
  'temporary' => [],
  'exclude' => [],
];

echo json_encode([
  'success' => true,
  'year' => $year,
  'defaults' => $defaults,
  'settings' => $settings,
  'defaults_detail' => $defaults_detail,
], JSON_UNESCAPED_UNICODE);
exit;
