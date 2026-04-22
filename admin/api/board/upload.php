<?php
// Admin Board Upload API (generic file upload)

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);

$uploadRoot = __DIR__ . '/../../uploads/board/';
$uploadUrl  = '/admin/uploads/board/';

// Simple debug logger
// Ensure logs directory exists
$logsDir = __DIR__ . '/../../../logs';
if (!is_dir($logsDir)) { @mkdir($logsDir, 0755, true); }
$debugLog = $logsDir . '/upload.log';
@file_put_contents($debugLog, "==== Upload start ".date('c')." ===\n", FILE_APPEND);

// ensure base upload root exists with group-writable permissions
$oldUmask = umask(002);
if (!is_dir($uploadRoot)) { @mkdir($uploadRoot, 0775, true); }
if (!is_writable($uploadRoot)) { @chmod($uploadRoot, 0775); }
if (!is_writable($uploadRoot)) {
    @file_put_contents($debugLog, "Upload root not writable: {$uploadRoot}\n", FILE_APPEND);
}

if (!isset($_FILES['file'])) {
    @file_put_contents($debugLog, "No file field found in \\$_FILES\n", FILE_APPEND);
    echo json_encode(['success'=>false,'error'=>'No file uploaded (missing field: file)']);
    exit;
}

$file = $_FILES['file'];

// Check PHP upload error code
if (!empty($file['error'])) {
    $errMap = [
        UPLOAD_ERR_INI_SIZE => 'The uploaded file exceeds upload_max_filesize in php.ini',
        UPLOAD_ERR_FORM_SIZE => 'The uploaded file exceeds MAX_FILE_SIZE directive that was specified in the HTML form',
        UPLOAD_ERR_PARTIAL => 'The uploaded file was only partially uploaded',
        UPLOAD_ERR_NO_FILE => 'No file was uploaded',
        UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder on server',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
        UPLOAD_ERR_EXTENSION => 'File upload stopped by extension',
    ];
    $msg = $errMap[$file['error']] ?? ('Unknown upload error code: '.$file['error']);
    @file_put_contents($debugLog, "PHP upload error: {$msg}\n", FILE_APPEND);
    echo json_encode(['success'=>false,'error'=>$msg]);
    exit;
}

if (!is_uploaded_file($file['tmp_name'])) {
    @file_put_contents($debugLog, "tmp_name not an uploaded file: ".$file['tmp_name']."\n", FILE_APPEND);
    echo json_encode(['success'=>false,'error'=>'No file uploaded (invalid tmp file)']);
    exit;
}

$orig = $file['name'];
$tmp  = $file['tmp_name'];
$size = (int)$file['size'];
$mime = function_exists('mime_content_type') ? mime_content_type($tmp) : ($file['type'] ?? '');
$ext  = strtolower(pathinfo($orig, PATHINFO_EXTENSION));

// Check against ini limits for clarity
$maxUpload = ini_get('upload_max_filesize');
$maxPost = ini_get('post_max_size');
@file_put_contents($debugLog, "orig={$orig} size={$size} mime={$mime} ext={$ext} upload_max_filesize={$maxUpload} post_max_size={$maxPost}\n", FILE_APPEND);

$allowedImages = ['jpg','jpeg','png','gif','webp','heic','heif'];
$allowedVideos = ['mp4','webm','ogg','mov','m4v'];
$allowedDocs   = ['pdf','doc','docx','xls','xlsx','ppt','pptx','txt','hwp','ppts'];
$allowedAll    = array_merge($allowedImages, $allowedVideos, $allowedDocs);

if (!in_array($ext, $allowedAll)) {
    @file_put_contents($debugLog, "Unsupported extension: {$ext}\n", FILE_APPEND);
    echo json_encode(['success'=>false,'error'=>'Unsupported file extension']);
    exit;
}

$subdir = in_array($ext, $allowedImages) ? 'images' : (in_array($ext, $allowedVideos) ? 'videos' : 'files');
$destDir = rtrim($uploadRoot, '/').'/'.$subdir.'/'.date('Ymd').'/';
if (!is_dir($destDir)) { @mkdir($destDir, 0775, true); }
if (!is_writable($destDir)) { @chmod($destDir, 0775); }
@file_put_contents($debugLog, "destDir={$destDir} writable=".(is_writable($destDir)?'yes':'no')." owner=".@fileowner($destDir)." perms=".substr(sprintf('%o', @fileperms($destDir)), -4)."\n", FILE_APPEND);

$base = preg_replace('/[^a-zA-Z0-9_-]/','', pathinfo($orig, PATHINFO_FILENAME));
if ($base === '') { $base = 'file_'.date('His'); }
$fname = $base.'_'.uniqid().'.'.$ext;
$path  = $destDir.$fname;

if (!move_uploaded_file($tmp, $path)) {
    @file_put_contents($debugLog, "Failed to move uploaded file to {$path}\n", FILE_APPEND);
    // Provide extra hints
    $hint = '';
    if (!is_writable(dirname($path))) { $hint = 'Destination directory is not writable'; }
    echo json_encode(['success'=>false,'error'=>'Failed to move uploaded file', 'hint'=>$hint]);
    exit;
}

$url = rtrim($uploadUrl,'/').'/'.$subdir.'/'.date('Ymd').'/'.$fname;

// image meta & thumbnail
$width=null; $height=null; $duration=null; $thumb_url=null;
if (in_array($ext, $allowedImages)) {
    $info = @getimagesize($path); if ($info) { $width=$info[0]; $height=$info[1]; }
    $tname = 'thumb_'.$fname;
    $tpath = dirname($path).'/'.$tname;
    $usedIntervention = false;
    // Try Intervention Image first if available
    $autoloads = [
        __DIR__ . '/../../../../vendor/autoload.php', // /home/plant/html/vendor/autoload.php
        __DIR__ . '/../../../vendor/autoload.php',    // /home/plant/html/admin/vendor/autoload.php (if present)
        __DIR__ . '/../../vendor/autoload.php',       // fallback
    ];
    foreach ($autoloads as $autoload) {
        if (file_exists($autoload)) { require_once $autoload; break; }
    }
    // Force GD for stability
    $usedIntervention = false;
    /*
    if (class_exists('Intervention\\Image\\ImageManager')) {
            try {
                $driver = (class_exists('Intervention\\Image\\Drivers\\Imagick\\Driver') && extension_loaded('imagick'))
                    ? new \Intervention\Image\Drivers\Imagick\Driver()
                    : new \Intervention\Image\Drivers\Gd\Driver();
                $manager = new \Intervention\Image\ImageManager($driver);
                $image = $manager->read($path)->cover(400, 400, 'center');
                $image->save($tpath, 85);
                $usedIntervention = file_exists($tpath);
            } catch (\Exception $e) {
                @file_put_contents($debugLog, 'Intervention thumbnail error: '.$e->getMessage()."\n", FILE_APPEND);
            }
    }
    */
    // Fallback to GD
    if (!$usedIntervention && function_exists('imagecreatetruecolor') && $width && $height) {
        $srcImg = null;
        if ($ext === 'jpg' || $ext === 'jpeg') $srcImg = @imagecreatefromjpeg($path);
        elseif ($ext === 'png') $srcImg = @imagecreatefrompng($path);
        elseif ($ext === 'gif') $srcImg = @imagecreatefromgif($path);
        elseif ($ext === 'webp' && function_exists('imagecreatefromwebp')) $srcImg = @imagecreatefromwebp($path);
        if ($srcImg) {
            $tw=400; $th=400; $dst = imagecreatetruecolor($tw,$th);
            if (in_array($ext, ['png','gif'])) { imagecolortransparent($dst, imagecolorallocatealpha($dst, 0, 0, 0, 127)); imagealphablending($dst, false); imagesavealpha($dst, true);}            
            $src_aspect = $width / max(1,$height);
            $dst_aspect = $tw / $th;
            if ($src_aspect > $dst_aspect) { $new_height = $th; $new_width = (int)round($th * $src_aspect); $src_x = (int)round(($new_width - $tw)/2/($new_width/$width)); $src_y = 0; $src_w = $width - 2*$src_x; $src_h = $height; }
            else { $new_width = $tw; $new_height = (int)round($tw / $src_aspect); $src_y = (int)round(($new_height - $th)/2/($new_height/$height)); $src_x = 0; $src_w = $width; $src_h = $height - 2*$src_y; }
            imagecopyresampled($dst, $srcImg, 0, 0, max(0,$src_x), max(0,$src_y), $tw, $th, max(1,$src_w), max(1,$src_h));
            if ($ext === 'jpg' || $ext === 'jpeg') imagejpeg($dst, $tpath, 85);
            elseif ($ext === 'png') imagepng($dst, $tpath, 6);
            elseif ($ext === 'gif') imagegif($dst, $tpath);
            elseif ($ext === 'webp' && function_exists('imagewebp')) imagewebp($dst, $tpath, 85);
            imagedestroy($dst); imagedestroy($srcImg);
        }
    }
    if (file_exists($tpath)) { $thumb_url = rtrim($uploadUrl,'/').'/'.$subdir.'/'.date('Ymd').'/'.$tname; }
}

// Return JSON; storing in DB is up to caller via create/update

echo json_encode([
    'success'=>true,
    'file'=>[
        'url'=>$url,
        'thumb_url'=>$thumb_url,
        'path'=>$path,
        'original_name'=>$orig,
        'size'=>$size,
        'mime'=>$mime,
        'ext'=>$ext,
        'width'=>$width,
        'height'=>$height,
        'duration'=>$duration,
        'id'=>uniqid('upload_', true)
    ]
], JSON_UNESCAPED_UNICODE);

@file_put_contents($debugLog, "Upload success url={$url}\n", FILE_APPEND);

// restore umask
umask($oldUmask);
