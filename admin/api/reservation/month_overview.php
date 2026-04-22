<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

$year  = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('n');
if ($year < 2000 || $year > 2100 || $month < 1 || $month > 12) { echo json_encode(['success'=>false,'message'=>'year/month 파라미터 오류']); exit; }

$start = sprintf('%04d-%02d-01', $year, $month);
$end   = date('Y-m-t', strtotime($start));

try {
  $sql = "SELECT reserved_date,
                 COUNT(*) AS total_slots,
                 SUM(CASE WHEN capacity > 0 THEN 1 ELSE 0 END) AS operating_slots,
                 SUM(capacity) AS total_capacity,
                 SUM(reserved_count) AS total_reserved,
                 SUM(GREATEST(capacity - reserved_count, 0)) AS total_left
          FROM group_reservation_timeslots
          WHERE reserved_date BETWEEN ? AND ?
          GROUP BY reserved_date";
  $stmt = $pdo->prepare($sql);
  $stmt->execute([$start, $end]);
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

  $map = [];
  foreach ($rows as $r) {
    $date = $r['reserved_date'];
    $op = (int)$r['operating_slots'];
    $left = (int)$r['total_left'];
    $map[$date] = [
      'total_slots'     => (int)$r['total_slots'],
      'operating_slots'  => $op,
      'total_capacity'   => (int)$r['total_capacity'],
      'total_reserved'   => (int)$r['total_reserved'],
      'total_left'       => $left,
      'all_sold_out'     => ($op > 0 && $left === 0)
    ];
  }

  echo json_encode(['success'=>true,'year'=>$year,'month'=>$month,'items'=>$map], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
