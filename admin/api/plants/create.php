<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'error'=>'DB connection failed']); exit; }

$data = $_POST;
if (empty($data) && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
  $raw = file_get_contents('php://input');
  $data = json_decode($raw, true) ?: [];
}

$koreanName = isset($data['korean_name']) ? trim((string)$data['korean_name']) : '';
if ($koreanName === '') { echo json_encode(['success'=>false,'error'=>'korean_name required']); exit; }

$fields = [
  'korean_name','scientific_name','english_name','usage','flower_language','origin','distribution_area',
  'feature','culture_note','places_note','places_geojson','thumb_url','tags_json','views'
];
$payload = ['korean_name' => $koreanName];
foreach ($fields as $f) {
  if ($f === 'korean_name') continue;
  if (array_key_exists($f,$data)) { $payload[$f] = $data[$f]; }
}
$payload['updated_at'] = date('Y-m-d H:i:s');

$photos = [];
if (isset($data['photos']) && is_array($data['photos'])) { $photos = $data['photos']; }

// tags_json: JSON 배열(최대 20개)
$tagsJsonArr = [];
if (isset($data['tags_json']) && is_array($data['tags_json'])) {
  $tagsJsonArr = array_values(array_filter(array_map(function($v){
    $t = trim((string)$v);
    return $t === '' ? null : $t;
  }, $data['tags_json'])));
  if (count($tagsJsonArr) > 20) $tagsJsonArr = array_slice($tagsJsonArr, 0, 20);
  $payload['tags_json'] = json_encode($tagsJsonArr, JSON_UNESCAPED_UNICODE);
}

// 기존 tags(배열, 호환용)도 허용. 없으면 tags_json에서 유도
$tags = [];
if (isset($data['tags']) && is_array($data['tags'])) { $tags = $data['tags']; }
elseif (!empty($tagsJsonArr)) { $tags = $tagsJsonArr; }

try {
  $pdo->beginTransaction();
  $cols = array_map(fn($c)=>'`'.$c.'`', array_keys($payload));
  $place = rtrim(str_repeat('?,', count($payload)), ',');
  $sql = 'INSERT INTO `plants` ('.implode(',', $cols).') VALUES ('.$place.')';
  $stmt = $pdo->prepare($sql);
  $stmt->execute(array_values($payload));
  $plantId = (int)$pdo->lastInsertId();

  if (!empty($photos)) {
    if (count($photos) > 10) { throw new Exception('사진은 최대 10장까지 등록할 수 있습니다.'); }
    $stmtPhoto = $pdo->prepare('INSERT INTO `plant_photos` (plant_id, file_url, original_name, sort_order) VALUES (?, ?, ?, ?)');
    $order = 0;
    foreach ($photos as $photo) {
      $url = isset($photo['file_url']) ? trim((string)$photo['file_url']) : '';
      if ($url === '') continue;
      $orig = isset($photo['original_name']) ? trim((string)$photo['original_name']) : null;
      $sort = isset($photo['sort_order']) ? (int)$photo['sort_order'] : $order;
      $stmtPhoto->execute([$plantId, $url, $orig, $sort]);
      $order++;
    }
  }

  if (!empty($tags)) {
    $stmtTag = $pdo->prepare('INSERT INTO `plant_tags` (plant_id, tag) VALUES (?, ?)');
    $seen = [];
    foreach ($tags as $tag) {
      $t = trim((string)$tag);
      if ($t === '' || isset($seen[mb_strtolower($t, 'UTF-8')])) continue;
      $seen[mb_strtolower($t, 'UTF-8')] = true;
      $stmtTag->execute([$plantId, $t]);
    }
  }

  $pdo->commit();
  echo json_encode(['success'=>true,'id'=>$plantId]);
} catch (Throwable $e) {
  if ($pdo->inTransaction()) { $pdo->rollBack(); }
  echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
