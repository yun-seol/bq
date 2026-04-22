<?php
// Admin Board Crop Thumbnail API
// Input (multipart/form-data or JSON):
// - image_path or image_url (one required)
// - x, y, width, height (crop box in pixels on the original image)
// - out_w, out_h (optional output size for 1:1, default 400x400)
// - ratio: '1:1' | '4:3' | '16:9' (기본 1:1)
// - all: true 시 3종 비율을 모두 생성
// - resize_max_w, resize_max_h (optional) 원본을 기준으로 종횡비를 유지하며 축소 리사이즈 사본 생성
// Returns: { success, thumb_url, thumbs?:{..}, resized_url?: string }

header('Content-Type: application/json; charset=utf-8');

// Logging setup
$logsDir = __DIR__ . '/../../../logs';
if (!is_dir($logsDir)) { @mkdir($logsDir, 0755, true); }
$cropLog = $logsDir . '/crop.log';
@file_put_contents($cropLog, "==== Crop start ".date('c')." ===\n", FILE_APPEND);

// Helper to read input
$input = [];
if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    $input = json_decode($raw, true) ?: [];
} else {
    $input = $_POST;
}

$image_path = trim($input['image_path'] ?? '');
$image_url  = trim($input['image_url'] ?? '');
$x = isset($input['x']) ? (int)$input['x'] : null;
$y = isset($input['y']) ? (int)$input['y'] : null;
$w = isset($input['width']) ? (int)$input['width'] : null;
$h = isset($input['height']) ? (int)$input['height'] : null;
// 기본 출력 크기 (1:1)
$out_w = max(1, (int)($input['out_w'] ?? 400));
$out_h = max(1, (int)($input['out_h'] ?? 400));
// 비율 선택: '1:1' | '4:3' | '16:9' (기본 1:1)
$ratio = trim((string)($input['ratio'] ?? '1:1'));
if (in_array($ratio, ['1x1','1*1'])) $ratio = '1:1';
if (in_array($ratio, ['4x3','4*3'])) $ratio = '4:3';
if (in_array($ratio, ['16x9','16*9'])) $ratio = '16:9';
// 추가 비율 동시 생성 여부 (기본: false -> 선택 비율만 생성)
$generate_all = isset($input['all']) ? (bool)$input['all'] : false;
// Optional resize-only (keep aspect, downscale) for content view convenience
$resize_max_w = isset($input['resize_max_w']) ? (int)$input['resize_max_w'] : 0;
$resize_max_h = isset($input['resize_max_h']) ? (int)$input['resize_max_h'] : 0;

if (!$image_path && !$image_url) {
    @file_put_contents($cropLog, "Missing image_path/image_url\n", FILE_APPEND);
    echo json_encode(['success'=>false,'message'=>'image_path 또는 image_url 이 필요합니다.']);
    exit;
}

// Resolve to local filesystem path if URL under this host (e.g. /admin/uploads/board/...)
if (!$image_path && $image_url) {
    // Accept site-relative URL
    if (strpos($image_url, 'http://') === 0 || strpos($image_url, 'https://') === 0) {
        // Do not fetch remote for security; only allow same-host site-relative path via parse_url
        $parsed = parse_url($image_url);
        $image_path = $parsed['path'] ?? '';
    } else {
        $image_path = $image_url;
    }
}

// Map URL path to filesystem
$docRoot = realpath(__DIR__ . '/../../..'); // /home/plant/html/admin -> go up to /home/plant/html
if (!$docRoot) { $docRoot = dirname(__DIR__, 3); }

$fs_path = $image_path;
if ($image_path && $image_path[0] === '/') {
    $fs_path = realpath($docRoot . $image_path);
}

if (!$fs_path || !file_exists($fs_path)) {
    @file_put_contents($cropLog, "File not found: ".$fs_path." from ".$image_path." / ".$image_url."\n", FILE_APPEND);
    echo json_encode(['success'=>false,'message'=>'원본 이미지를 찾을 수 없습니다.']);
    exit;
}

if ($x === null || $y === null || $w === null || $h === null) {
    @file_put_contents($cropLog, "Missing crop params x/y/w/h\n", FILE_APPEND);
    echo json_encode(['success'=>false,'message'=>'x,y,width,height 파라미터가 필요합니다.']);
    exit;
}

// Prepare output paths
$dir = dirname($fs_path);
$baseName = pathinfo($fs_path, PATHINFO_FILENAME);
$extName = pathinfo($fs_path, PATHINFO_EXTENSION);
$t1 = $dir . '/' . $baseName . '_crop_1x1.' . $extName;
$t43 = $dir . '/' . $baseName . '_crop_4x3.' . $extName;
$t169 = $dir . '/' . $baseName . '_crop_16x9.' . $extName;
// resized (aspect preserved, fit into max box)
$resized = ($resize_max_w>0 && $resize_max_h>0) ? ($dir . '/' . $baseName . "_resized_{$resize_max_w}x{$resize_max_h}." . $extName) : null;

// Try Intervention Image first if available
$usedIntervention = false;
// Find composer autoload
$autoloadFound = false;
$autoloads = [
    __DIR__ . '/../../../../vendor/autoload.php',
    __DIR__ . '/../../../vendor/autoload.php',
    __DIR__ . '/../../vendor/autoload.php',
];
foreach ($autoloads as $al) { if (file_exists($al)) { require_once $al; $autoloadFound = true; break; } }
if ($autoloadFound) {
    if (class_exists('Intervention\\Image\\ImageManager')) {
        try {
            $driver = (class_exists('Intervention\\Image\\Drivers\\Imagick\\Driver') && extension_loaded('imagick'))
                ? new \Intervention\Image\Drivers\Imagick\Driver()
                : new \Intervention\Image\Drivers\Gd\Driver();
            $manager = new \Intervention\Image\ImageManager($driver);
            // Read once
            $img = $manager->read($fs_path);
            $src_w = $img->width();
            $src_h = $img->height();
            $x = max(0, min($x, $src_w - 1));
            $y = max(0, min($y, $src_h - 1));
            $w = max(1, min($w, $src_w - $x));
            $h = max(1, min($h, $src_h - $y));
            // Focus center
            $cx = $x + $w/2.0; $cy = $y + $h/2.0;
            // helper to compute crop rect for aspect
            $mkRect = function(float $aspect) use ($cx,$cy,$src_w,$src_h) {
                $maxLeft=$cx; $maxRight=$src_w-$cx; $maxTop=$cy; $maxBottom=$src_h-$cy;
                $halfW = min($maxLeft, $maxRight);
                $halfH = min($maxTop, $maxBottom);
                // a = half-width
                $a = min($halfW, $aspect * $halfH);
                if ($a < 1) { $a = min($halfW, $aspect*$halfH, 1); }
                $cropW = max(1, (int)floor(2*$a));
                $cropH = max(1, (int)floor($cropW / $aspect));
                $sx = max(0, (int)round($cx - $cropW/2));
                $sy = max(0, (int)round($cy - $cropH/2));
                if ($sx + $cropW > $src_w) { $sx = $src_w - $cropW; }
                if ($sy + $cropH > $src_h) { $sy = $src_h - $cropH; }
                return [$sx,$sy,$cropW,$cropH];
            };
            $okMap = ['1:1'=>false,'4:3'=>false,'16:9'=>false];
            // helper process
            $proc = function(string $label, float $aspect, int $rw, int $rh, string $out) use ($manager,$fs_path,$mkRect,$cropLog,&$okMap) {
                [$sx,$sy,$sw,$sh] = $mkRect($aspect);
                $manager->read($fs_path)->crop($sw,$sh,$sx,$sy)->resize($rw,$rh)->save($out, 85);
                $ok = file_exists($out);
                $okMap[$label] = $ok;
                if (!$ok) { @file_put_contents($cropLog, "Intervention save failed: {$label} -> {$out}\n", FILE_APPEND); }
            };
            if ($generate_all || $ratio==='1:1') $proc('1:1', 1.0, $out_w, $out_h, $t1);
            if ($generate_all || $ratio==='4:3') $proc('4:3', 4/3, 800, 600, $t43);
            if ($generate_all || $ratio==='16:9') $proc('16:9', 16/9, 1280, 720, $t169);

            // Optional resize (contain)
            if ($resized) {
                try {
                    $img2 = $manager->read($fs_path);
                    $srcw = $img2->width(); $srch = $img2->height();
                    $scale = min($resize_max_w / max(1,$srcw), $resize_max_h / max(1,$srch), 1); // downscale only
                    $rw = max(1, (int)floor($srcw * $scale));
                    $rh = max(1, (int)floor($srch * $scale));
                    $img2->resize($rw, $rh)->save($resized, 85);
                } catch (\Exception $e2) {
                    @file_put_contents($cropLog, "Intervention resize error: ".$e2->getMessage()."\n", FILE_APPEND);
                }
            }

            $usedIntervention = ($generate_all
                ? ($okMap['1:1'] && $okMap['4:3'] && $okMap['16:9'])
                : ($okMap[$ratio] ?? false));
            @file_put_contents($cropLog, "Intervention OK map: ".json_encode($okMap, JSON_UNESCAPED_UNICODE)."\n", FILE_APPEND);
        } catch (\Exception $e) {
            @file_put_contents($cropLog, "Intervention error: ".$e->getMessage()."\n", FILE_APPEND);
            // fall back to GD
        }
    }
}

if (!$usedIntervention) {
    $info = @getimagesize($fs_path);
    if (!$info) { @file_put_contents($cropLog, "getimagesize failed\n", FILE_APPEND); echo json_encode(['success'=>false,'message'=>'이미지 형식을 인식할 수 없습니다.']); exit; }
    $mime = $info['mime'] ?? '';
    $ext = '';
    switch ($mime) {
        case 'image/jpeg': $ext = 'jpg'; break;
        case 'image/png': $ext = 'png'; break;
        case 'image/gif': $ext = 'gif'; break;
        case 'image/webp': $ext = 'webp'; break;
        default: echo json_encode(['success'=>false,'message'=>'지원하지 않는 이미지 형식입니다.']); exit;
    }

    $src = null;
    if ($ext === 'jpg') $src = @imagecreatefromjpeg($fs_path);
    elseif ($ext === 'png') $src = @imagecreatefrompng($fs_path);
    elseif ($ext === 'gif') $src = @imagecreatefromgif($fs_path);
    elseif ($ext === 'webp' && function_exists('imagecreatefromwebp')) $src = @imagecreatefromwebp($fs_path);
    if (!$src) { @file_put_contents($cropLog, "Failed to open image for GD: $fs_path\n", FILE_APPEND); echo json_encode(['success'=>false,'message'=>'이미지를 열 수 없습니다.']); exit; }

    $src_w = imagesx($src); $src_h = imagesy($src);
    $x = max(0, min($x, $src_w - 1));
    $y = max(0, min($y, $src_h - 1));
    $w = max(1, min($w, $src_w - $x));
    $h = max(1, min($h, $src_h - $y));
    $cx = $x + $w/2.0; $cy = $y + $h/2.0;
    $mkRect = function(float $aspect) use ($cx,$cy,$src_w,$src_h) {
        $maxLeft=$cx; $maxRight=$src_w-$cx; $maxTop=$cy; $maxBottom=$src_h-$cy;
        $halfW = min($maxLeft, $maxRight);
        $halfH = min($maxTop, $maxBottom);
        $a = min($halfW, $aspect * $halfH);
        if ($a < 1) { $a = 1; }
        $cropW = max(1, (int)floor(2*$a));
        $cropH = max(1, (int)floor($cropW / $aspect));
        $sx = max(0, (int)round($cx - $cropW/2));
        $sy = max(0, (int)round($cy - $cropH/2));
        if ($sx + $cropW > $src_w) { $sx = $src_w - $cropW; }
        if ($sy + $cropH > $src_h) { $sy = $src_h - $cropH; }
        return [$sx,$sy,$cropW,$cropH];
    };
    // helper save
    $saveImg = function($dstImg, $pathOut) use ($ext) {
        $ok = false;
        if ($ext === 'jpg') $ok = imagejpeg($dstImg, $pathOut, 85);
        elseif ($ext === 'png') $ok = imagepng($dstImg, $pathOut, 6);
        elseif ($ext === 'gif') $ok = imagegif($dstImg, $pathOut);
        elseif ($ext === 'webp' && function_exists('imagewebp')) $ok = imagewebp($dstImg, $pathOut, 85);
        return $ok;
    };

    $okMap = ['1:1'=>false,'4:3'=>false,'16:9'=>false];
    $do11 = function() use ($mkRect,$src,$out_w,$out_h,$saveImg,$t1,&$okMap,$ext) {
        [$sx,$sy,$sw,$sh] = $mkRect(1.0);
        $dst = imagecreatetruecolor($out_w, $out_h);
        if (in_array($ext, ['png','gif'])) { imagecolortransparent($dst, imagecolorallocatealpha($dst, 0, 0, 0, 127)); imagealphablending($dst, false); imagesavealpha($dst, true);}    
        imagecopyresampled($dst, $src, 0, 0, $sx, $sy, $out_w, $out_h, $sw, $sh);
        $okMap['1:1'] = $saveImg($dst, $t1); imagedestroy($dst);
    };
    $do43 = function() use ($mkRect,$src,$saveImg,$t43,&$okMap,$ext) {
        [$sx,$sy,$sw,$sh] = $mkRect(4/3);
        $dst = imagecreatetruecolor(800, 600);
        if (in_array($ext, ['png','gif'])) { imagecolortransparent($dst, imagecolorallocatealpha($dst, 0, 0, 0, 127)); imagealphablending($dst, false); imagesavealpha($dst, true);}    
        imagecopyresampled($dst, $src, 0, 0, $sx, $sy, 800, 600, $sw, $sh);
        $okMap['4:3'] = $saveImg($dst, $t43); imagedestroy($dst);
    };
    $do169 = function() use ($mkRect,$src,$saveImg,$t169,&$okMap,$ext) {
        [$sx,$sy,$sw,$sh] = $mkRect(16/9);
        $dst = imagecreatetruecolor(1280, 720);
        if (in_array($ext, ['png','gif'])) { imagecolortransparent($dst, imagecolorallocatealpha($dst, 0, 0, 0, 127)); imagealphablending($dst, false); imagesavealpha($dst, true);}    
        imagecopyresampled($dst, $src, 0, 0, $sx, $sy, 1280, 720, $sw, $sh);
        $okMap['16:9'] = $saveImg($dst, $t169); imagedestroy($dst);
    };
    if ($generate_all || $ratio==='1:1') $do11();
    if ($generate_all || $ratio==='4:3') $do43();
    if ($generate_all || $ratio==='16:9') $do169();
    imagedestroy($src);
    $okSel = $generate_all ? ($okMap['1:1'] && $okMap['4:3'] && $okMap['16:9']) : ($okMap[$ratio] ?? false);
    if (!$okSel) { @file_put_contents($cropLog, "GD save failed map: ".json_encode($okMap)."\n", FILE_APPEND); echo json_encode(['success'=>false,'message'=>'썸네일 저장에 실패했습니다.']); exit; }

    // GD optional resize
    if ($resized) {
        $srcw = $info[0]; $srch = $info[1];
        $scale = min($resize_max_w / max(1,$srcw), $resize_max_h / max(1,$srch), 1);
        $rw = max(1, (int)floor($srcw * $scale));
        $rh = max(1, (int)floor($srch * $scale));
        if ($rw>0 && $rh>0) {
            $dst2 = imagecreatetruecolor($rw, $rh);
            if (in_array($ext, ['png','gif'])) { imagecolortransparent($dst2, imagecolorallocatealpha($dst2, 0, 0, 0, 127)); imagealphablending($dst2, false); imagesavealpha($dst2, true);}    
            $src2 = null;
            if ($ext === 'jpg') $src2 = @imagecreatefromjpeg($fs_path);
            elseif ($ext === 'png') $src2 = @imagecreatefrompng($fs_path);
            elseif ($ext === 'gif') $src2 = @imagecreatefromgif($fs_path);
            elseif ($ext === 'webp' && function_exists('imagecreatefromwebp')) $src2 = @imagecreatefromwebp($fs_path);
            if ($src2) {
                imagecopyresampled($dst2, $src2, 0, 0, 0, 0, $rw, $rh, imagesx($src2), imagesy($src2));
                $saveImg($dst2, $resized);
                imagedestroy($dst2); imagedestroy($src2);
            }
        }
    }
}

// Build URLs from paths
$t1_url = str_replace('\\', '/', str_replace($docRoot, '', $t1));
$t43_url = str_replace('\\', '/', str_replace($docRoot, '', $t43));
$t169_url = str_replace('\\', '/', str_replace($docRoot, '', $t169));
if ($resized) { $resized_url = str_replace('\\', '/', str_replace($docRoot, '', $resized)); }
// choose by ratio
$selected_url = ($ratio==='4:3') ? $t43_url : (($ratio==='16:9') ? $t169_url : $t1_url);

$resp = ['success'=>true, 'thumb_url'=>$selected_url];
if ($generate_all) {
    $resp['thumbs'] = ['1:1'=>$t1_url, '4:3'=>$t43_url, '16:9'=>$t169_url];
}
if (!empty($resized) && file_exists($resized)) { $resp['resized_url'] = $resized_url; }
echo json_encode($resp, JSON_UNESCAPED_UNICODE);
@file_put_contents($cropLog, "Crop success ratio={$ratio} url={$selected_url}\n", FILE_APPEND);
