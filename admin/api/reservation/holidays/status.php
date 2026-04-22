<?php
require_once __DIR__ . '/../../../config/Database.php';
require_once __DIR__ . '/../../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'error'=>'DB 연결 실패']); exit; }

$year = isset($_GET['year']) ? (int)$_GET['year'] : 0;
$mode = trim((string)($_GET['mode'] ?? 'summary')); // summary | years

try {
  if ($mode === 'years') {
    $years = [];
    $y1 = $pdo->query('SELECT DISTINCT `year` FROM group_reservation_public_holidays ORDER BY `year`')->fetchAll(PDO::FETCH_COLUMN) ?: [];
    $y2 = $pdo->query('SELECT DISTINCT YEAR(holiday_date) FROM group_reservation_holidays ORDER BY 1')->fetchAll(PDO::FETCH_COLUMN) ?: [];
    $years = array_values(array_unique(array_map('intval', array_merge($y1, $y2))));
    sort($years);
    echo json_encode(['success'=>true,'years'=>$years], JSON_UNESCAPED_UNICODE);
    exit;
  }

  if ($year <= 0) {
    // 최근 연도 자동 감지
    $yr = (int)($pdo->query('SELECT COALESCE(MAX(`year`), 0) FROM group_reservation_public_holidays')->fetchColumn());
    if ($yr <= 0) { $yr = (int)date('Y'); }
    $year = $yr;
  }

  // 원본 공휴일 수
  $stPH = $pdo->prepare('SELECT COUNT(*), MIN(holiday_date), MAX(holiday_date) FROM group_reservation_public_holidays WHERE `year` = ?');
  $stPH->execute([$year]);
  [$ph_count, $ph_first, $ph_last] = $stPH->fetch(PDO::FETCH_NUM) ?: [0, null, null];

  // 최종 휴관일 수
  $stEff = $pdo->prepare('SELECT COUNT(*), MIN(holiday_date), MAX(holiday_date) FROM group_reservation_holidays WHERE YEAR(holiday_date) = ?');
  $stEff->execute([$year]);
  [$eff_count, $eff_first, $eff_last] = $stEff->fetch(PDO::FETCH_NUM) ?: [0, null, null];

  // 설정 요약
  $stSet = $pdo->prepare('SELECT use_holidays, weekly, temporary, exclude FROM group_reservation_holiday_settings WHERE year = ?');
  $stSet->execute([$year]);
  $row = $stSet->fetch(PDO::FETCH_ASSOC) ?: null;
  $use = $row ? ((int)$row['use_holidays'] === 1) : null;
  $weekly = $row && !empty($row['weekly']) ? (json_decode($row['weekly'], true) ?: []) : [];
  $temporary = $row && !empty($row['temporary']) ? (json_decode($row['temporary'], true) ?: []) : [];
  $exclude = $row && !empty($row['exclude']) ? (json_decode($row['exclude'], true) ?: []) : [];

  $out = [
    'success' => true,
    'year' => $year,
    'public_holidays' => [
      'count' => (int)$ph_count,
      'first' => $ph_first,
      'last'  => $ph_last,
    ],
    'effective_holidays' => [
      'count' => (int)$eff_count,
      'first' => $eff_first,
      'last'  => $eff_last,
    ],
    'settings' => [
      'use_holidays' => $use,
      'weekly' => $weekly,
      'temporary_count' => count($temporary),
      'exclude_count' => count($exclude),
    ],
  ];

  echo json_encode($out, JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
