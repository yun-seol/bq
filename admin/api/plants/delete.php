<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'error'=>'DB connection failed']); exit; }

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) { echo json_encode(['success'=>false,'error'=>'id required']); exit; }

try {
  $pdo->beginTransaction();

  // [파일 삭제 로직 추가]
  // 1. 첨부 사진들 조회
  $stmtPhotos = $pdo->prepare('SELECT file_url FROM plant_photos WHERE plant_id = ?');
  $stmtPhotos->execute([$id]);
  $files = $stmtPhotos->fetchAll(PDO::FETCH_COLUMN);

  // 2. 썸네일 조회
  $stmtThumb = $pdo->prepare('SELECT thumb_url FROM plants WHERE id = ?');
  $stmtThumb->execute([$id]);
  $thumb = $stmtThumb->fetchColumn();
  if ($thumb) {
    $files[] = $thumb;
  }

  // 3. 실제 파일 삭제
  foreach ($files as $url) {
    $u = trim((string)$url);
    if (!$u) continue;
    $path = $_SERVER['DOCUMENT_ROOT'] . $u;
    if (file_exists($path) && is_file($path)) {
      @unlink($path);
    }
  }

  // 4. 종속 데이터 삭제 (DB) - CASCADE 미설정 대비 및 명시적 정리
  $pdo->prepare('DELETE FROM `plant_photos` WHERE `plant_id` = ?')->execute([$id]);
  $pdo->prepare('DELETE FROM `plant_tags` WHERE `plant_id` = ?')->execute([$id]);

  // 5. 본체 삭제
  $stmt = $pdo->prepare('DELETE FROM `plants` WHERE `id` = ?');
  $ok = $stmt->execute([$id]);
  $affected = $stmt->rowCount();
  $pdo->commit();
  echo json_encode(['success'=>(bool)$ok,'affected'=>$affected]);
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
