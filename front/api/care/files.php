<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { http_response_code(500); echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

$t = trim((string)($_GET['t'] ?? ''));
$tableParam = trim((string)($_GET['table'] ?? ''));
if ($tableParam !== '' && preg_match('/^[a-zA-Z0-9_]+$/', $tableParam)) {
  $base = preg_replace('/_+(board|images|files|comment)$/','',$tableParam);
} else if ($t === 'gardening') {
  $base = 'botanical_gardening';
} else {
  $base = 'botanical_gardening';
}

$postId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($postId <= 0) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'id 필요']); exit; }

$tblImages = $base . '_images';
$tblFiles  = $base . '_files';

try {
  // 첨부 이미지 목록
  $sqlI = "SELECT id, post_id, original_name, file_path, thumbnail_path, file_size, width, height, mime_type, is_thumbnail, sort_order FROM `$tblImages` WHERE post_id = ? ORDER BY is_thumbnail DESC, sort_order ASC, id ASC";
  $stI = $pdo->prepare($sqlI); $stI->execute([$postId]);
  $images = $stI->fetchAll(PDO::FETCH_ASSOC) ?: [];

  // 첨부 파일 목록
  $sqlF = "SELECT id, post_id, original_name, file_path, file_size, mime_type, created_at FROM `$tblFiles` WHERE post_id = ? ORDER BY id ASC";
  $stF = $pdo->prepare($sqlF); $stF->execute([$postId]);
  $files = $stF->fetchAll(PDO::FETCH_ASSOC) ?: [];

  echo json_encode(['success'=>true, 'images'=>$images, 'files'=>$files], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
