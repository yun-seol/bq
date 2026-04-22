<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';

header('Content-Type: application/json; charset=utf-8');

$csvPath = dirname(__DIR__, 3) . '/포항_식물_정보_완성.csv';

if (!is_file($csvPath) || !is_readable($csvPath)) {
  echo json_encode(['success' => false, 'error' => 'CSV 파일을 찾을 수 없거나 읽을 수 없습니다.', 'path' => $csvPath], JSON_UNESCAPED_UNICODE);
  exit;
}

try {
  $pdo = Database::getInstance()->getConnection();
} catch (Throwable $e) {
  echo json_encode(['success' => false, 'error' => 'DB 연결 실패: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
  exit;
}

// 중복 체크 여부 (같은 korean_name 이 이미 있으면 건너뛰기)
$skipIfExists = true;

$inserted = 0;
$skipped  = 0;
$errors   = [];

if (($fh = fopen($csvPath, 'r')) === false) {
  echo json_encode(['success' => false, 'error' => 'CSV 파일을 열 수 없습니다.'], JSON_UNESCAPED_UNICODE);
  exit;
}

// 첫 줄(헤더) 스킵
$header = fgetcsv($fh);

// 컬럼 인덱스 매핑 (0-based)
$IDX_KOR_NAME      = 0;  // 식물명(국문)
$IDX_ENG_NAME      = 1;  // 영문명
$IDX_SCI_NAME      = 2;  // 학명
$IDX_USAGE         = 3;  // 용도
$IDX_FLOWER_LANG   = 4;  // 꽃말
$IDX_ORIGIN        = 5;  // 원산지
$IDX_DIST_AREA     = 6;  // 분포면적
$IDX_FEATURE       = 7;  // 식물특징
$IDX_FEATURE_DTL   = 8;  // 식물특징_상세 (DB feature 에 이어 붙임)
$IDX_CULTURE       = 9;  // 문화/예술_TV언급 -> culture_note
$IDX_PLACE_NOTE    = 10; // 포항 인근 관찰 장소 -> places_note 앞부분
$IDX_COLONY_ADDR   = 11; // 군락지_주소 -> places_note 에 이어 붙임
$IDX_LAT           = 12; // 군락지_위도
$IDX_LNG           = 13; // 군락지_경도

$pdo->beginTransaction();

try {
  $stmtCheck = $pdo->prepare('SELECT `id` FROM `plants` WHERE `korean_name` = ? LIMIT 1');
  $stmtIns   = $pdo->prepare('INSERT INTO `plants` (
    `korean_name`, `scientific_name`, `english_name`, `usage`, `flower_language`,
    `origin`, `distribution_area`, `feature`, `culture_note`, `places_note`,
    `places_geojson`, `thumb_url`, `tags_json`, `views`, `updated_at`
  ) VALUES (
    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?
  )');

  $now = date('Y-m-d H:i:s');

  while (($row = fgetcsv($fh)) !== false) {
    if (count($row) === 0) continue;

    $koreanName = trim((string)($row[$IDX_KOR_NAME] ?? ''));
    if ($koreanName === '') {
      $skipped++;
      continue;
    }

    if ($skipIfExists) {
      $stmtCheck->execute([$koreanName]);
      if ($stmtCheck->fetchColumn()) {
        $skipped++;
        continue;
      }
    }

    $engName    = trim((string)($row[$IDX_ENG_NAME] ?? ''));
    $sciName    = trim((string)($row[$IDX_SCI_NAME] ?? ''));
    $usage      = trim((string)($row[$IDX_USAGE] ?? ''));
    $flowerLang = trim((string)($row[$IDX_FLOWER_LANG] ?? ''));
    $origin     = trim((string)($row[$IDX_ORIGIN] ?? ''));
    $distArea   = trim((string)($row[$IDX_DIST_AREA] ?? ''));

    $feature    = trim((string)($row[$IDX_FEATURE] ?? ''));
    $featureDtl = trim((string)($row[$IDX_FEATURE_DTL] ?? ''));
    if ($featureDtl !== '') {
      $feature = $feature === '' ? $featureDtl : ($feature . "\n\n" . $featureDtl);
    }

    $culture    = trim((string)($row[$IDX_CULTURE] ?? ''));

    $placeNote  = trim((string)($row[$IDX_PLACE_NOTE] ?? ''));
    $colonyAddr = trim((string)($row[$IDX_COLONY_ADDR] ?? ''));
    if ($colonyAddr !== '') {
      $placeNote = $placeNote === ''
        ? ('군락지: ' . $colonyAddr)
        : ($placeNote . "\n군락지: " . $colonyAddr);
    }

    $lat = trim((string)($row[$IDX_LAT] ?? ''));
    $lng = trim((string)($row[$IDX_LNG] ?? ''));

    $placesGeojson = null;
    if ($lat !== '' && $lng !== '' && is_numeric($lat) && is_numeric($lng)) {
      $placesGeojson = json_encode([
        'type' => 'FeatureCollection',
        'features' => [[
          'type' => 'Feature',
          'geometry' => [
            'type' => 'Point',
            'coordinates' => [ (float)$lng, (float)$lat ]
          ],
          'properties' => [
            'name' => $koreanName,
            'source' => '포항_식물_정보_완성.csv'
          ]
        ]]
      ], JSON_UNESCAPED_UNICODE);
    }

    $thumbUrl  = null; // 초기에는 이미지 없음
    $tagsJson  = null; // 필요 시 나중에 수정 화면에서 설정

    try {
      $stmtIns->execute([
        $koreanName,
        $sciName,
        $engName,
        $usage,
        $flowerLang,
        $origin,
        $distArea,
        $feature,
        $culture,
        $placeNote,
        $placesGeojson,
        $thumbUrl,
        $tagsJson,
        $now,
      ]);
      $inserted++;
    } catch (Throwable $ie) {
      $errors[] = [
        'plant' => $koreanName,
        'message' => $ie->getMessage(),
      ];
    }
  }

  fclose($fh);
  $pdo->commit();

  echo json_encode([
    'success'   => true,
    'inserted'  => $inserted,
    'skipped'   => $skipped,
    'error_cnt' => count($errors),
    'errors'    => $errors,
  ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
} catch (Throwable $e) {
  if ($pdo->inTransaction()) {
    $pdo->rollBack();
  }
  fclose($fh);
  echo json_encode([
    'success' => false,
    'error'   => $e->getMessage(),
  ], JSON_UNESCAPED_UNICODE);
}
