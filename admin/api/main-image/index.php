<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { http_response_code(500); echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

$table = DB_PREFIX . 'main_images';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function json_input(){
  if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    if (is_array($data)) return $data;
  }
  return $_POST ?: [];
}

function pagination(){
  $page = max(1, (int)($_GET['page'] ?? 1));
  $per = min(100, max(1, (int)($_GET['per_page'] ?? 10)));
  $offset = ($page - 1) * $per;
  return [$page,$per,$offset];
}

function normalize_date($value): ?string {
  if ($value === null || $value === '') {
    return null;
  }
  if (is_string($value)) {
    $value = trim($value);
    if ($value === '') {
      return null;
    }
    if (strpos($value, 'T') !== false) {
      $value = str_replace('T', ' ', $value) . ':00';
    }
  }
  return $value;
}

function parse_item_id(array $data = []): int {
  $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
  if ($id <= 0 && isset($data['id'])) {
    $id = (int)$data['id'];
  }
  if ($id <= 0) {
    $pi = $_SERVER['PATH_INFO'] ?? '';
    if ($pi && preg_match('#/(\d+)$#', $pi, $m)) {
      $id = (int)$m[1];
    }
  }
  if ($id <= 0) {
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    if ($uriPath && preg_match('#/main-image/(\d+)$#', $uriPath, $m)) {
      $id = (int)$m[1];
    }
  }
  return $id;
}

function column_exists(PDO $pdo, string $table, string $column): bool {
  $quoted = $pdo->quote($column);
  $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}` LIKE {$quoted}");
  return $stmt && $stmt->fetch() !== false;
}

function resolve_media(array $data, ?array $existing = null): array {
  $existingMediaType = $existing['media_type'] ?? 'image';
  $existingImage = $existing['image_url'] ?? null;
  $existingVideo = $existing['video_url'] ?? null;

  $type = $data['media_type'] ?? $existingMediaType;
  if (!in_array($type, ['image', 'video'], true)) {
    $type = 'image';
  }

  $image = (isset($data['image_url']) && $data['image_url'] !== '') ? $data['image_url'] : $existingImage;
  $video = (isset($data['video_url']) && $data['video_url'] !== '') ? $data['video_url'] : $existingVideo;

  if ($type === 'image') {
    return [
      'media_type' => 'image',
      'image_url' => $image,
      'video_url' => $existingVideo,
    ];
  }

  if (!empty($video)) {
    return [
      'media_type' => 'video',
      'image_url' => $image,
      'video_url' => $video,
    ];
  }

  if (!empty($data['link_url']) && preg_match('/^(https?:\/\/)?(www\.)?(youtube\.com|youtu\.be)\//i', $data['link_url'])) {
    return [
      'media_type' => 'video',
      'image_url' => $image,
      'video_url' => $data['link_url'],
    ];
  }

  return [
    'media_type' => $type,
    'image_url' => $image,
    'video_url' => $existingVideo,
  ];
}

function ensure_schema(PDO $pdo, string $table): void {
  static $done = false;
  if ($done) { return; }
  $sql = "CREATE TABLE IF NOT EXISTS `{$table}` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(255) NULL,
    `position` VARCHAR(50) NOT NULL DEFAULT 'main',
    `main_title` VARCHAR(255) NULL,
    `sub_title` VARCHAR(255) NULL,
    `description` TEXT NULL,
    `media_type` ENUM('image','video') NOT NULL DEFAULT 'image',
    `image_url` VARCHAR(512) NULL,
    `video_url` VARCHAR(512) NULL,
    `link_url` VARCHAR(512) NULL,
    `menu_id` INT NULL,
    `menu_path` VARCHAR(255) NULL,
    `sub_code` VARCHAR(20) NULL,
    `target` VARCHAR(20) NOT NULL DEFAULT '_self',
    `start_date` DATETIME NULL,
    `end_date` DATETIME NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_by` INT NULL,
    `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    INDEX (`is_active`), INDEX(`sort_order`), INDEX(`start_date`), INDEX(`end_date`), INDEX(`menu_id`), INDEX(`menu_path`), INDEX(`position`), INDEX(`sub_code`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
  $pdo->exec($sql);

  $columns = [
    'position' => "ADD COLUMN `position` VARCHAR(50) NOT NULL DEFAULT 'main'",
    'main_title' => "ADD COLUMN `main_title` VARCHAR(255) NULL",
    'sub_title' => "ADD COLUMN `sub_title` VARCHAR(255) NULL",
    'description' => "ADD COLUMN `description` TEXT NULL",
    'media_type' => "ADD COLUMN `media_type` ENUM('image','video') NOT NULL DEFAULT 'image'",
    'image_url' => "ADD COLUMN `image_url` VARCHAR(512) NULL",
    'video_url' => "ADD COLUMN `video_url` VARCHAR(512) NULL",
    'link_url' => "ADD COLUMN `link_url` VARCHAR(512) NULL",
    'menu_id' => "ADD COLUMN `menu_id` INT NULL",
    'menu_path' => "ADD COLUMN `menu_path` VARCHAR(255) NULL",
    'sub_code' => "ADD COLUMN `sub_code` VARCHAR(20) NULL",
    'target' => "ADD COLUMN `target` VARCHAR(20) NOT NULL DEFAULT '_self'",
  ];

  foreach ($columns as $name => $ddl) {
    if (column_exists($pdo, $table, $name)) {
      continue;
    }
    $pdo->exec("ALTER TABLE `{$table}` {$ddl}");
  }

  $done = true;
}

try {
  ensure_schema($pdo, $table);
  if ($method === 'GET') {
    // Detail: accept id from query or PATH_INFO like /admin/api/main-image/123
    $id = parse_item_id();
    if ($id > 0) {
      $st = $pdo->prepare("SELECT * FROM `{$table}` WHERE id = ?");
      $st->execute([$id]);
      $row = $st->fetch(PDO::FETCH_ASSOC);
      if (!$row) { http_response_code(404); echo json_encode(['success'=>false,'message'=>'존재하지 않습니다.']); exit; }
      echo json_encode(['success'=>true,'data'=>$row], JSON_UNESCAPED_UNICODE); exit;
    }
    // List
    [$page,$per,$offset] = pagination();
    $q = trim((string)($_GET['q'] ?? ''));
    $is_active = ($_GET['is_active'] ?? '') !== '' ? (int)$_GET['is_active'] : null;
    $where = '1=1'; $params=[];
    if ($q !== '') { $where .= ' AND (title LIKE ? OR main_title LIKE ? OR sub_title LIKE ? OR description LIKE ? OR link_url LIKE ?)'; $params[] = '%'.$q.'%'; $params[] = '%'.$q.'%'; $params[] = '%'.$q.'%'; $params[] = '%'.$q.'%'; $params[] = '%'.$q.'%'; }
    if ($is_active !== null) { $where .= ' AND is_active = ?'; $params[] = $is_active; }
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM `{$table}` WHERE {$where}");
    $stmt->execute($params);
    $total = (int)$stmt->fetchColumn();

    $sql = "SELECT * FROM `{$table}` WHERE {$where} ORDER BY sort_order ASC, id DESC LIMIT {$per} OFFSET {$offset}";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $items = $st->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['success'=>true,'data'=>$items,'pagination'=>['total'=>$total,'current_page'=>$page,'per_page'=>$per]], JSON_UNESCAPED_UNICODE); exit;
  }
  elseif ($method === 'POST') {
    $data = json_input();
    $title = trim((string)($data['title'] ?? ''));
    if ($title === '') { echo json_encode(['success'=>false,'message'=>'제목은 필수입니다.']); exit; }
    $position = (isset($data['position']) && in_array($data['position'], ['main','sub'], true)) ? $data['position'] : 'main';
    $target = (isset($data['target']) && in_array($data['target'], ['_self','_blank'], true)) ? $data['target'] : '_self';
    $media = resolve_media($data);
    if (empty($media['image_url']) && empty($media['video_url'])) { echo json_encode(['success'=>false,'message'=>'이미지 또는 영상 중 하나는 필수입니다.']); exit; }
    $payload = [
      'title' => $title,
      'position' => $position,
      'main_title' => isset($data['main_title']) ? trim((string)$data['main_title']) : null,
      'sub_title' => isset($data['sub_title']) ? trim((string)$data['sub_title']) : null,
      'description' => $data['description'] ?? null,
      'media_type' => $media['media_type'],
      'image_url' => $media['image_url'],
      'video_url' => $media['video_url'],
      'link_url'  => $data['link_url'] ?? null,
      'menu_id'   => isset($data['menu_id']) ? (int)$data['menu_id'] : null,
      'menu_path' => ($position === 'sub') ? ($data['menu_path'] ?? null) : null,
      'sub_code'  => ($position === 'sub' && isset($data['sub_code']) && $data['sub_code'] !== '') ? (string)$data['sub_code'] : null,
      'target'    => $target,
      'start_date'=> normalize_date($data['start_date'] ?? null),
      'end_date'  => normalize_date($data['end_date'] ?? null),
      'is_active' => isset($data['is_active']) ? (int)$data['is_active'] : 1,
      'sort_order'=> isset($data['sort_order']) ? (int)$data['sort_order'] : 0,
      'created_by'=> null,
      'created_at'=> date('Y-m-d H:i:s'),
      'updated_at'=> date('Y-m-d H:i:s'),
    ];
    if ($payload['sort_order'] === 0) {
      $next = $pdo->query("SELECT COALESCE(MAX(sort_order), 0) + 1 AS nextval FROM `{$table}`")->fetch(PDO::FETCH_ASSOC);
      $payload['sort_order'] = (int)($next['nextval'] ?? 1);
    }
    $cols = array_keys($payload);
    $sql = 'INSERT INTO `'.$table.'` ('.implode(',', $cols).') VALUES ('.rtrim(str_repeat('?,', count($cols)),',').')';
    $pdo->prepare($sql)->execute(array_values($payload));
    echo json_encode(['success'=>true,'id'=>$pdo->lastInsertId()]); exit;
  }
  elseif ($method === 'PUT' || ($method === 'POST' && isset($_GET['_method']) && strtolower($_GET['_method'])==='put')) {
    $data = json_input();
    $id = parse_item_id($data);
    if ($id<=0) { echo json_encode(['success'=>false,'message'=>'id 필요']); exit; }
    $st = $pdo->prepare("SELECT * FROM `{$table}` WHERE id = ?");
    $st->execute([$id]);
    $existing = $st->fetch(PDO::FETCH_ASSOC);
    if (!$existing) { echo json_encode(['success'=>false,'message'=>'존재하지 않습니다.']); exit; }

    if (isset($data['position']) && !in_array($data['position'], ['main','sub'], true)) {
      unset($data['position']);
    }
    if (isset($data['target']) && !in_array($data['target'], ['_self','_blank'], true)) {
      $data['target'] = '_self';
    }
    if (isset($data['media_type']) && !in_array($data['media_type'], ['image','video'], true)) {
      unset($data['media_type']);
    }

    $position = $data['position'] ?? ($existing['position'] ?? 'main');
    $media = resolve_media($data, $existing);
    if ($media['image_url'] === null && $media['video_url'] === null && empty($existing['image_url']) && empty($existing['video_url'])) {
      echo json_encode(['success'=>false,'message'=>'이미지 또는 영상 중 최소 하나는 유지되어야 합니다.']); exit;
    }

    $fields = ['title','position','sub_code','main_title','sub_title','description','media_type','image_url','video_url','link_url','menu_id','menu_path','target','start_date','end_date','is_active','sort_order'];
    $set=[]; $vals=[];
    foreach ($fields as $f) {
      if (!array_key_exists($f, $data) && !in_array($f, ['image_url','video_url','media_type'], true)) {
        continue;
      }
      $set[] = "$f = ?";
      if (in_array($f, ['image_url','video_url','media_type'], true)) {
        $vals[] = $media[$f] !== null ? $media[$f] : ($existing[$f] ?? null);
      } elseif ($f === 'position') {
        $vals[] = $position;
      } elseif ($f === 'sub_code') {
        if ($position !== 'sub') {
          $vals[] = null;
        } else {
          $vals[] = ($data[$f] !== null && $data[$f] !== '') ? (string)$data[$f] : ($existing[$f] ?? null);
        }
      } elseif ($f === 'menu_path') {
        if ($position !== 'sub') {
          $vals[] = null;
        } else {
          $vals[] = $data[$f] ?? ($existing[$f] ?? null);
        }
      } elseif ($f === 'menu_id') {
        $vals[] = ($data[$f] === null || $data[$f] === '') ? null : (int)$data[$f];
      } elseif (in_array($f, ['is_active','sort_order'], true)) {
        $vals[] = isset($data[$f]) ? (int)$data[$f] : (int)($existing[$f] ?? 0);
      } elseif (in_array($f, ['start_date','end_date'], true)) {
        $vals[] = normalize_date($data[$f] ?? ($existing[$f] ?? null));
      } else {
        $vals[] = $data[$f];
      }
    }
    $set[] = 'updated_at = ?'; $vals[] = date('Y-m-d H:i:s');
    $vals[] = $id;
    $sql = 'UPDATE `'.$table.'` SET '.implode(', ',$set).' WHERE id = ?';
    $pdo->prepare($sql)->execute($vals);
    echo json_encode(['success'=>true]); exit;
  }
  elseif ($method === 'DELETE') {
    $id = parse_item_id();
    if ($id<=0) { echo json_encode(['success'=>false,'message'=>'id 필요']); exit; }
    $pdo->prepare('DELETE FROM `'.$table.'` WHERE id = ?')->execute([$id]);
    echo json_encode(['success'=>true]); exit;
  }
  else {
    http_response_code(405); echo json_encode(['success'=>false,'message'=>'허용되지 않은 메서드']); exit;
  }
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
