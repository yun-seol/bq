<?php
require_once __DIR__ . '/../../../admin/config/Database.php';
require_once __DIR__ . '/../../../admin/config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

$date = isset($_GET['date']) ? (string)$_GET['date'] : '';
if ($date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) { echo json_encode(['success'=>false,'message'=>'date(YYYY-MM-DD) 필요']); exit; }

function isClosedDay(PDO $pdo, string $date): bool {
  // Holiday table
  $st = $pdo->prepare('SELECT 1 FROM group_reservation_holidays WHERE holiday_date = ? LIMIT 1');
  $st->execute([$date]);
  if ($st->fetch()) return true;
  // Weekly closed
  $wd = (int)date('w', strtotime($date));
  $st2 = $pdo->prepare('SELECT is_closed FROM group_reservation_weekly_closed WHERE weekday = ?');
  $st2->execute([$wd]);
  $row = $st2->fetch(PDO::FETCH_ASSOC);
  if ($row && (int)$row['is_closed'] === 1) return true;
  // Tuesday substitute if Monday closed and Monday is holiday
  if ($wd === 2) { // Tue
    $monTs = strtotime($date . ' -1 day');
    $mon = date('Y-m-d', $monTs);
    $st3 = $pdo->prepare('SELECT is_closed FROM group_reservation_weekly_closed WHERE weekday = 1');
    $st3->execute();
    $rowW = $st3->fetch(PDO::FETCH_ASSOC);
    $monClosedWeekly = $rowW && (int)$rowW['is_closed'] === 1;
    // Exclude "정기휴무" entries from substitute-holiday trigger
    $st4 = $pdo->prepare('SELECT title FROM group_reservation_holidays WHERE holiday_date = ? LIMIT 1');
    $st4->execute([$mon]);
    $title = $st4->fetchColumn();
    $monHoliday = false;
    if ($title !== false) {
      $t = trim((string)$title);
      $monHoliday = ($t === '' || strpos($t, '정기휴무') !== 0);
    }
    if ($monClosedWeekly && $monHoliday) return true;
  }
  // Weekend policy: allow only weekdays (Mon-Fri)
  if ($wd === 0 || $wd === 6) return true;
  return false;
}

try {
  $closed = isClosedDay($pdo, $date);
  $slots = [];
  $slotsList = [];
  if (!$closed) {
    $stmt = $pdo->prepare('SELECT slot_code, start_time, end_time, slot_label, capacity, reserved_count, note FROM group_reservation_timeslots WHERE reserved_date = ? ORDER BY start_time IS NULL, start_time ASC, slot_code ASC');
    $stmt->execute([$date]);
    $slotsList = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    $pref = [];
    foreach ($slotsList as $r) {
      $code = (string)($r['slot_code'] ?? '');
      if ($code === '') continue;
      $hasTime = !empty($r['start_time']);
      if (isset($slots[$code])) {
        // Prefer rows having start_time/end_time/label (new schema). Do not let legacy NULL-time rows override.
        if (!empty($pref[$code]) && !$hasTime) { continue; }
      }
      $pref[$code] = $hasTime ? 1 : ($pref[$code] ?? 0);
      $slots[$code] = ['capacity'=>(int)($r['capacity'] ?? 0),'reserved_count'=>(int)($r['reserved_count'] ?? 0)];
    }
  }
  $pr = $pdo->query('SELECT price_child, price_teen, price_adult FROM group_reservation_pricing WHERE id=1')->fetch(PDO::FETCH_ASSOC) ?: ['price_child'=>1000,'price_teen'=>1500,'price_adult'=>2000];
  // 기본 요금 목록(pricing_base): 활성 항목만 반환
  try {
    $stmtPb = $pdo->query("SELECT id, code, label, amount, sort_order FROM group_reservation_pricing_base WHERE active=1 ORDER BY sort_order ASC, id ASC");
    $pricingBase = $stmtPb->fetchAll(PDO::FETCH_ASSOC) ?: [];
  } catch (Throwable $e) {
    $pricingBase = [];
  }
  echo json_encode(['success'=>true,'date'=>$date,'closed'=>$closed,'timeslots'=>$slots,'timeslots_list'=>$slotsList,'pricing'=>$pr,'pricing_base'=>$pricingBase], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
