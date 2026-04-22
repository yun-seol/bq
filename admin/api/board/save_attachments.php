<?php
// Save attachments (images/files) to a specific board post
// POST JSON: {
//   table_name: 'notice',
//   post_id: 123,
//   attachments: [
//     {type: 'image', original_name, file_path, file_size, mime_type, width, height, thumbnail_path, is_thumbnail, sort_order},
//     {type: 'file', original_name, file_path, file_size, mime_type, sort_order}
//   ]
// }
// Returns: { success: true }

require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';

header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

// Debug log
$__debugLog = sys_get_temp_dir() . '/attach_debug.log';
@file_put_contents($__debugLog, "==== save_attachments start " . date('c') . "====\n", FILE_APPEND);

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) { echo json_encode(['success'=>false,'message'=>'JSON 본문이 필요합니다.']); exit; }

$table_name = trim($data['table_name'] ?? '');
$post_id = (int)($data['post_id'] ?? 0);
$attachments = $data['attachments'] ?? [];

if ($table_name === '' || $post_id <= 0) { @file_put_contents($__debugLog, "bad params table_name={$table_name} post_id={$post_id}\n", FILE_APPEND); echo json_encode(['success'=>false,'message'=>'table_name, post_id가 필요합니다.']); exit; }
if (!preg_match('/^[a-zA-Z0-9_]+$/', $table_name)) { echo json_encode(['success'=>false,'message'=>'잘못된 table_name']); exit; }
if (!is_array($attachments)) { echo json_encode(['success'=>false,'message'=>'attachments 형식 오류']); exit; }

$base = (defined('BOARD_PREFIX') ? BOARD_PREFIX : '') . $table_name . '_';
$boardTbl = $base . 'board';
$imgTbl = $base . 'images';
$fileTbl = $base . 'files';

try {
    $pdo->beginTransaction();

    // Read existing columns for images/files table to build dynamic INSERTs
    $imgCols = [];
    $fileCols = [];
    try {
      $desc = $pdo->query('DESCRIBE `'.$imgTbl.'`');
      $imgCols = array_map(function($r){ return is_array($r)?$r['Field']:($r->Field??null); }, $desc->fetchAll(PDO::FETCH_ASSOC));
    } catch (Throwable $e) { $imgCols = []; @file_put_contents($__debugLog, "describe images failed: ".$e->getMessage()."\n", FILE_APPEND); }
    try {
      $desc = $pdo->query('DESCRIBE `'.$fileTbl.'`');
      $fileCols = array_map(function($r){ return is_array($r)?$r['Field']:($r->Field??null); }, $desc->fetchAll(PDO::FETCH_ASSOC));
    } catch (Throwable $e) { $fileCols = []; @file_put_contents($__debugLog, "describe files failed: ".$e->getMessage()."\n", FILE_APPEND); }

    // Validate post exists
    $st = $pdo->prepare("SELECT id FROM `$boardTbl` WHERE id = ? LIMIT 1");
    $st->execute([$post_id]);
    if (!$st->fetchColumn()) { @file_put_contents($__debugLog, "post not found id={$post_id} in {$boardTbl}\n", FILE_APPEND); throw new RuntimeException('게시글을 찾을 수 없습니다.'); }

    $imgCount = 0; $fileCount = 0;

    foreach ($attachments as $att) {
        if (!is_array($att)) continue;
        $type = $att['type'] ?? '';
        @file_put_contents($__debugLog, "processing att type={$type}\n", FILE_APPEND);
        if ($type === 'image' || $type === 'video' || $type === 'audio') {
            $original_name = substr((string)($att['original_name'] ?? ''), 0, 255);
            $file_path = substr((string)($att['file_path'] ?? ''), 0, 512);
            $file_size = (int)($att['file_size'] ?? 0);
            $width = isset($att['width']) ? (int)$att['width'] : null;
            $height = isset($att['height']) ? (int)$att['height'] : null;
            $mime_type = substr((string)($att['mime_type'] ?? ''), 0, 128);
            $thumbnail_path = isset($att['thumbnail_path']) ? substr((string)$att['thumbnail_path'], 0, 512) : null;
            $is_thumbnail = (int)($att['is_thumbnail'] ?? 0);
            $video_provider = isset($att['video_provider']) ? substr((string)$att['video_provider'], 0, 32) : null;
            $video_id = isset($att['video_id']) ? substr((string)$att['video_id'], 0, 64) : null;
            $sort_order = (int)($att['sort_order'] ?? 0);

            // Build dynamic insert for images table
            $cols = ['post_id','original_name','file_path','file_size','width','height','mime_type','media_type','thumbnail_path','is_thumbnail','video_provider','video_id','sort_order'];
            $vals = [$post_id,$original_name,$file_path,$file_size,$width,$height,$mime_type,$type,$thumbnail_path,$is_thumbnail,$video_provider,$video_id,$sort_order];
            $useCols = []; $useVals = [];
            foreach ($cols as $i=>$c) { if (in_array($c, $imgCols, true)) { $useCols[] = '`'.$c.'`'; $useVals[] = $vals[$i]; } }
            if (!$useCols) { throw new RuntimeException('images 테이블 컬럼 정보를 읽을 수 없습니다.'); }
            $place = rtrim(str_repeat('?,', count($useCols)), ',');
            $sql = 'INSERT INTO `'.$imgTbl.'` ('.implode(',', $useCols).') VALUES ('.$place.')';
            $pdo->prepare($sql)->execute($useVals);
            @file_put_contents($__debugLog, "inserted image/media with cols=[".implode(',', $useCols)."]\n", FILE_APPEND);
            $imgCount++;
        } elseif ($type === 'file' || $type === 'document') {
            $original_name = substr((string)($att['original_name'] ?? ''), 0, 255);
            $file_path = substr((string)($att['file_path'] ?? ''), 0, 512);
            $file_size = (int)($att['file_size'] ?? 0);
            $mime_type = substr((string)($att['mime_type'] ?? ''), 0, 128);

            // Build dynamic insert for files table
            $cols = ['post_id','original_name','file_path','file_size','mime_type'];
            $vals = [$post_id,$original_name,$file_path,$file_size,$mime_type];
            $useCols = []; $useVals = [];
            foreach ($cols as $i=>$c) { if (in_array($c, $fileCols, true)) { $useCols[] = '`'.$c.'`'; $useVals[] = $vals[$i]; } }
            if (!$useCols) { throw new RuntimeException('files 테이블 컬럼 정보를 읽을 수 없습니다.'); }
            $place = rtrim(str_repeat('?,', count($useCols)), ',');
            $sql = 'INSERT INTO `'.$fileTbl.'` ('.implode(',', $useCols).') VALUES ('.$place.')';
            $pdo->prepare($sql)->execute($useVals);
            @file_put_contents($__debugLog, "inserted file with cols=[".implode(',', $useCols)."]\n", FILE_APPEND);
            $fileCount++;
        }
    }

    // Ensure counter columns exist on board table
    $boardEnsure = [
        'image_count' => 'ALTER TABLE `'.$boardTbl.'` ADD COLUMN image_count INT NOT NULL DEFAULT 0',
        'file_count'  => 'ALTER TABLE `'.$boardTbl.'` ADD COLUMN file_count INT NOT NULL DEFAULT 0',
        'updated_at'  => 'ALTER TABLE `'.$boardTbl.'` ADD COLUMN updated_at DATETIME NULL'
    ];
    foreach ($boardEnsure as $col => $sqlAlt) {
        $chk = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
        $chk->execute([$boardTbl, $col]);
        if ((int)$chk->fetchColumn() === 0) { try { $pdo->exec($sqlAlt); } catch (Throwable $e) {} }
    }

    // Update counters (do not fail whole transaction if counter update fails)
    try {
      $stmtCnt = $pdo->prepare('UPDATE `'.$boardTbl.'` SET image_count = image_count + ?, file_count = file_count + ?, updated_at = NOW() WHERE id = ?');
      $stmtCnt->execute([$imgCount,$fileCount,$post_id]);
      @file_put_contents($__debugLog, "counters updated img={$imgCount} file={$fileCount}\n", FILE_APPEND);
    } catch (Throwable $e) {
      @file_put_contents($__debugLog, "counter update failed: ".$e->getMessage()."\n", FILE_APPEND);
    }

    $pdo->commit();
    echo json_encode(['success'=>true,'images_added'=>$imgCount,'files_added'=>$fileCount], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) { $pdo->rollBack(); }
    @file_put_contents($__debugLog, "error: ".$e->getMessage()."\n", FILE_APPEND);
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
