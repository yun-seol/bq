<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

$year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');
$month = isset($_GET['month']) ? (int)$_GET['month'] : 0;

// Helper: fetch or ensure public holidays for KR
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
      foreach ($arr as $row) {
        if (!empty($row['date'])) { $ins->execute([$year, $row['date'], $row['localName'] ?? ($row['name'] ?? null)]); }
      }
    }
  } catch (Throwable $e) { /* ignore fetch failures */ }
}

$items = [];
try {
  // 새로운 정책: group_reservation_holidays 테이블에 등록된 날짜만 휴일로 처리
  // 공휴일, 주간휴무 설정은 무시
  
  $set = [];
  $add = function($d, $title=null) use (&$set){ $set[$d] = ['holiday_date'=>$d, 'title'=>$title]; };
  
  // group_reservation_holidays 테이블에서 직접 조회
  $params = [$year];
  $sql = 'SELECT holiday_date, title FROM group_reservation_holidays WHERE YEAR(holiday_date)=?';
  if ($month > 0) { $sql .= ' AND MONTH(holiday_date)=?'; $params[] = $month; }
  $stH = $pdo->prepare($sql); $stH->execute($params);
  foreach(($stH->fetchAll(PDO::FETCH_ASSOC)?:[]) as $r){ 
    $add($r['holiday_date'], $r['title'] ?? '휴일'); 
  }

  // Output
  ksort($set);
  $items = array_values($set);
  echo json_encode(['success'=>true, 'items'=>$items], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
