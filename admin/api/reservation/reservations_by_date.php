<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

$date = isset($_GET['date']) ? (string)$_GET['date'] : '';
if ($date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { echo json_encode(['success'=>false,'message'=>'date(YYYY-MM-DD) 필요']); exit; }

try {
  // Reservations list for the date, grouped by slot
  $stmt = $pdo->prepare("SELECT id, reserved_date, slot_code, name, phone, tel, mobile, email, group_name, people_count, child_count, teen_count, adult_count, total_amount, attachment_path, status, created_at FROM group_reservations WHERE reserved_date = ? ORDER BY slot_code, id ASC");
  $stmt->execute([$date]);
  $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

  // Aggregate per slot
  $agg = [];
  try {
    $stSlots = $pdo->prepare('SELECT slot_code FROM group_reservation_timeslots WHERE reserved_date = ? ORDER BY start_time IS NULL, start_time ASC, slot_code ASC');
    $stSlots->execute([$date]);
    foreach (($stSlots->fetchAll(PDO::FETCH_COLUMN) ?: []) as $code) {
      $code = (string)$code;
      if ($code !== '') $agg[$code] = ['total'=>0];
    }
  } catch (Throwable $e) { /* ignore */ }
  foreach ($items as $it) {
    $slot = $it['slot_code'] ?? null; if (!$slot) continue;
    if (!isset($agg[$slot])) $agg[$slot] = ['total'=>0];
    $agg[$slot]['total'] += (int)($it['people_count'] ?? 0);
  }

  echo json_encode(['success'=>true,'date'=>$date,'items'=>$items,'summary'=>$agg], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
