<?php
// Admin CMS Upload Handler
require_once __DIR__ . '/../../../config/Database.php';
require_once __DIR__ . '/../../../config/Auth.php';
// Correct path to admin CMS config (defines CMS_* constants)
require_once __DIR__ . '/../../config/cms_config.php';

session_start();

// Optional auth check (uncomment to enforce login)
// $db = Database::getInstance();
// $auth = new Auth($db);
// if (!$auth->isLoggedIn()) {
//     http_response_code(403);
//     header('Content-Type: application/json; charset=utf-8');
//     echo json_encode(['success' => false, 'error' => 'Unauthorized']);
//     exit;
// }

header('Content-Type: application/json; charset=utf-8');

if (!isset($_FILES['file']) || !is_uploaded_file($_FILES['file']['tmp_name'])) {
    echo json_encode(['success' => false, 'error' => 'No file uploaded']);
    exit;
}

$file = $_FILES['file'];
$origName = $file['name'];
$tmpPath = $file['tmp_name'];
$size = (int)$file['size'];
$type = mime_content_type($tmpPath);

$ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
// Expand allowed images to include SVG
$allowedImages = CMS_ALLOWED_IMAGE_TYPES;
if (!in_array('svg', $allowedImages, true)) { $allowedImages[] = 'svg'; }
$allowed = array_merge($allowedImages, CMS_ALLOWED_VIDEO_TYPES);
if (!in_array($ext, $allowed, true)) {
    echo json_encode(['success' => false, 'error' => 'Unsupported file type (.' . $ext . ')']);
    exit;
}

// Choose subdir by type
$subdir = in_array($ext, $allowedImages, true) ? 'images' : (in_array($ext, CMS_ALLOWED_VIDEO_TYPES, true) ? 'videos' : 'files');
$destDir = rtrim(CMS_UPLOAD_PATH, '/').'/'.$subdir.'/';
if (!is_dir($destDir)) {
    if (!@mkdir($destDir, 0755, true) && !is_dir($destDir)) {
        echo json_encode(['success' => false, 'error' => 'Failed to create upload directory']);
        exit;
    }
}

$basename = pathinfo($origName, PATHINFO_FILENAME);
$basename = preg_replace('/[^a-zA-Z0-9_-]/', '', $basename);
if ($basename === '') $basename = 'file_'.date('YmdHis');
$filename = $basename.'_'.uniqid().'.'.$ext;
$destPath = $destDir.$filename;

if (!move_uploaded_file($tmpPath, $destPath)) {
    echo json_encode(['success' => false, 'error' => 'Failed to move uploaded file (permissions?)']);
    exit;
}

$url = rtrim(CMS_UPLOAD_URL, '/').'/'.$subdir.'/'.$filename;

// Try to read media meta
$width = null; $height = null; $duration = null;
if (in_array($ext, $allowedImages, true) && $ext !== 'svg') {
    $info = @getimagesize($destPath);
    if ($info) { $width = $info[0]; $height = $info[1]; }
}

// Video duration extraction could be added with ffprobe if available; skip for now

echo json_encode([
    'success' => true,
    'file' => [
        'url' => $url,
        'original_name' => $origName,
        'size' => $size,
        'width' => $width,
        'height' => $height,
        'duration' => $duration,
        'id' => uniqid('media_', true)
    ]
]);
