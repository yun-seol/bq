<?php
// Register a YouTube (or external) video to a board post without uploading a file
// POST JSON: { table_name: 'notice', post_id: 123, url: 'https://youtu.be/XXXX', sort_order: 0 }
// Returns: { success: true, data: { video_provider, video_id, thumbnail_url } }

require_once __DIR__ . '/../../../config/Database.php';
require_once __DIR__ . '/../../../config/config.php';

header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) { echo json_encode(['success'=>false,'message'=>'JSON 본문이 필요합니다.']); exit; }

$table_name = trim($data['table_name'] ?? '');
$post_id = (int)($data['post_id'] ?? 0);
$url = trim($data['url'] ?? '');
$sort_order = (int)($data['sort_order'] ?? 0);

if ($table_name === '' || $post_id <= 0 || $url === '') {
    echo json_encode(['success'=>false,'message'=>'table_name, post_id, url 이 필요합니다.']);
    exit;
}
if (!preg_match('/^[a-zA-Z0-9_]+$/', $table_name)) { echo json_encode(['success'=>false,'message'=>'잘못된 table_name']); exit; }

$provider = null; $vid = null; $thumb = null;

// Simple YouTube URL parser
if (preg_match('#(youtube\.com|youtu\.be)#i', $url)) {
    $provider = 'youtube';
    // youtu.be/VIDEOID
    if (preg_match('#youtu\.be/([A-Za-z0-9_-]{6,})#', $url, $m)) {
        $vid = $m[1];
    }
    // youtube.com/watch?v=VIDEOID
    if (!$vid && preg_match('#v=([A-Za-z0-9_-]{6,})#', $url, $m)) {
        $vid = $m[1];
    }
    // youtube.com/embed/VIDEOID
    if (!$vid && preg_match('#/embed/([A-Za-z0-9_-]{6,})#', $url, $m)) {
        $vid = $m[1];
    }
    if ($vid) {
        $thumb = "https://img.youtube.com/vi/{$vid}/hqdefault.jpg";
    }
}

if (!$provider || !$vid) {
    echo json_encode(['success'=>false,'message'=>'지원하지 않는 동영상 URL 이거나 video id 추출 실패']);
    exit;
}

$base = (defined('BOARD_PREFIX') ? BOARD_PREFIX : '') . $table_name . '_';
$boardTbl = $base . 'board';
$imgTbl = $base . 'images';

try {
    $pdo->beginTransaction();
    // Validate post exists
    $st = $pdo->prepare("SELECT id FROM `$boardTbl` WHERE id = ? LIMIT 1");
    $st->execute([$post_id]);
    if (!$st->fetchColumn()) { throw new RuntimeException('게시글을 찾을 수 없습니다.'); }

    // Insert as media_type=video. file_path will store the original url.
    $sql = "INSERT INTO `$imgTbl` (post_id, original_name, file_path, file_size, width, height, mime_type, media_type, thumbnail_path, is_thumbnail, video_provider, video_id, sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)";
    $params = [$post_id, $provider . ':' . $vid, $url, 0, null, null, null, 'video', $thumb, 0, $provider, $vid, $sort_order];
    $pdo->prepare($sql)->execute($params);

    // Update image_count (treat videos as image group for gallery-type)
    $pdo->prepare("UPDATE `$boardTbl` SET image_count = image_count + 1, updated_at = NOW() WHERE id = ?")->execute([$post_id]);

    $pdo->commit();
    echo json_encode(['success'=>true,'data'=>['video_provider'=>$provider,'video_id'=>$vid,'thumbnail_url'=>$thumb]]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
