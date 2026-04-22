<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'error'=>'DB connection failed']); exit; }

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

$data = $_POST;
if (empty($data) && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
  $raw = file_get_contents('php://input');
  $data = json_decode($raw, true) ?: [];
}
if ($id <= 0 && isset($data['id'])) {
  $id = (int)$data['id'];
}
if ($id <= 0) { echo json_encode(['success'=>false,'error'=>'id required']); exit; }

$fields = ['korean_name','scientific_name','english_name','usage','flower_language','origin','distribution_area','feature','culture_note','places_note','places_geojson','thumb_url','tags_json','views'];
$set=[]; $vals=[];
foreach ($fields as $f) { if (array_key_exists($f,$data)) { $set[] = '`'.$f.'` = ?'; $vals[] = $data[$f]; } }
$set[] = '`updated_at` = CURRENT_TIMESTAMP';

$photos = isset($data['photos']) && is_array($data['photos']) ? $data['photos'] : null;

// tags_json: JSON 배열(최대 20개)
$tagsJsonArr = null;
if (isset($data['tags_json']) && is_array($data['tags_json'])) {
  $tagsJsonArr = array_values(array_filter(array_map(function($v){
    $t = trim((string)$v);
    return $t === '' ? null : $t;
  }, $data['tags_json'])));
  if (count($tagsJsonArr) > 20) $tagsJsonArr = array_slice($tagsJsonArr, 0, 20);
  // set into $data for SET clause
  $data['tags_json'] = json_encode($tagsJsonArr, JSON_UNESCAPED_UNICODE);
}

// 기존 tags(배열, 호환용)도 허용. 없으면 tags_json에서 유도
$tags = isset($data['tags']) && is_array($data['tags']) ? $data['tags'] : null;
if ($tags === null && is_array($tagsJsonArr)) { $tags = $tagsJsonArr; }

try {
  $pdo->beginTransaction();

  // [파일 삭제 로직 추가] 기존 사진 목록 조회
  if (isset($photos) && is_array($photos)) {
    $stmtOld = $pdo->prepare('SELECT file_url FROM plant_photos WHERE plant_id = ?');
    $stmtOld->execute([$id]);
    $oldUrls = $stmtOld->fetchAll(PDO::FETCH_COLUMN); // 기존 DB에 있던 URL들

    // 이번 요청에 포함된 URL들 추출
    $newUrls = [];
    foreach ($photos as $p) {
      if (isset($p['file_url'])) $newUrls[] = trim((string)$p['file_url']);
    }

    // 기존엔 있었는데 새 목록엔 없는 것 -> 삭제 대상
    $diff = array_diff($oldUrls, $newUrls);
    foreach ($diff as $delUrl) {
      if (!$delUrl) continue;
      // URL이 http로 시작하면 로컬 파일 아닐 수 있으므로 체크(여기선 로컬 경로라 가정)
      // 보통 /uploads/... 형태로 저장됨
      $path = $_SERVER['DOCUMENT_ROOT'] . $delUrl;
      if (file_exists($path) && is_file($path)) {
        @unlink($path);
      }
    }
  }

  if (!empty($set)) {
    $vals[] = $id;
    $sql = 'UPDATE `plants` SET '.implode(', ', $set).' WHERE `id` = ?';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($vals);
  }

  if (is_array($photos)) {
    if (count($photos) > 10) { throw new Exception('사진은 최대 10장까지 등록할 수 있습니다.'); }
    $pdo->prepare('DELETE FROM `plant_photos` WHERE `plant_id` = ?')->execute([$id]);
    $stmtPhoto = $pdo->prepare('INSERT INTO `plant_photos` (plant_id, file_url, original_name, sort_order) VALUES (?, ?, ?, ?)');
    $order = 0;
    foreach ($photos as $photo) {
      $url = isset($photo['file_url']) ? trim((string)$photo['file_url']) : '';
      if ($url === '') continue;
      $orig = isset($photo['original_name']) ? trim((string)$photo['original_name']) : null;
      $sort = isset($photo['sort_order']) ? (int)$photo['sort_order'] : $order;
      $stmtPhoto->execute([$id, $url, $orig, $sort]);
      $order++;
    }
  }

  if (is_array($tags)) {
    $pdo->prepare('DELETE FROM `plant_tags` WHERE `plant_id` = ?')->execute([$id]);
    $stmtTag = $pdo->prepare('INSERT INTO `plant_tags` (plant_id, tag) VALUES (?, ?)');
    $seen = [];
    foreach ($tags as $tag) {
      $t = trim((string)$tag);
      if ($t === '' || isset($seen[mb_strtolower($t, 'UTF-8')])) continue;
      $seen[mb_strtolower($t, 'UTF-8')] = true;
      $stmtTag->execute([$id, $t]);
    }
  }

  $pdo->commit();
  echo json_encode(['success'=>true]);
} catch (Throwable $e) {
  if ($pdo->inTransaction()) { $pdo->rollBack(); }
  echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
