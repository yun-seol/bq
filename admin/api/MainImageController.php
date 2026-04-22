<?php
/**
 * Main Image API Controller
 */

require_once __DIR__ . '/BaseController.php';
require_once dirname(__DIR__) . '/config/Database.php';

class MainImageController extends BaseController {
    protected $table = DB_PREFIX . 'main_images';
    private static bool $schemaEnsured = false;

    public function __construct() {
        parent::__construct();
        $this->allowedRoles = ['super', 'admin', 'editor'];
        $this->ensureSchema();
    }

    public function get() {
        $params = $this->getPaginationParams();
        $page = $params['page'];
        $perPage = $params['per_page'];
        $offset = $params['offset'];

        $filters = [];
        $where = ' WHERE 1=1 ';
        if (isset($_GET['q']) && $_GET['q'] !== '') {
            $where .= " AND (title LIKE ? OR description LIKE ?)";
            $q = '%' . $_GET['q'] . '%';
            $filters[] = $q; $filters[] = $q;
        }
        if (isset($_GET['is_active']) && $_GET['is_active'] !== '') {
            $where .= " AND is_active = ?";
            $filters[] = (int)$_GET['is_active'];
        }

        $total = $this->db->query("SELECT COUNT(*) AS cnt FROM {$this->table} {$where}", $filters)->first()->cnt ?? 0;

        $items = $this->db->query(
            "SELECT * FROM {$this->table} {$where} ORDER BY sort_order ASC, id DESC LIMIT {$perPage} OFFSET {$offset}",
            $filters
        )->results();

        $this->sendSuccess($this->paginate($items, (int)$total, $page, $perPage));
    }

    public function getOne($id) {
        $item = $this->db->query("SELECT * FROM {$this->table} WHERE id = ?", [(int)$id])->first();
        if (!$item) {
            return $this->sendError('메인이미지를 찾을 수 없습니다.', [], 404);
        }
        $this->sendSuccess($item);
    }

    public function post() {
        $data = $this->getRequestData();
        $rules = ['title' => 'required'];
        $errors = $this->validate($data, $rules);
        if (!empty($errors)) {
            return $this->sendError('유효성 검증 오류입니다.', $errors, 422);
        }

        if (empty($data['media_type'])) {
            return $this->sendError('매체 유형을 선택하세요.', [], 422);
        }

        $position = isset($data['position']) && in_array($data['position'], ['main','sub']) ? $data['position'] : 'main';
        $target = (isset($data['target']) && in_array($data['target'], ['_self','_blank'])) ? $data['target'] : '_self';
        $data['target'] = $target;

        $media = $this->resolveMedia($data);
        if (!$media['image_url'] && !$media['video_url']) {
            return $this->sendError('이미지 또는 영상 중 하나는 필수입니다.', [], 422);
        }

        $payload = [
            'title' => trim($data['title']),
            'position' => $position,
            'main_title' => isset($data['main_title']) ? trim($data['main_title']) : null,
            'sub_title' => isset($data['sub_title']) ? trim($data['sub_title']) : null,
            'description' => $data['description'] ?? null,
            'image_url' => $media['image_url'],
            'video_url' => $media['video_url'],
            'media_type' => $media['media_type'],
            'link_url' => $data['link_url'] ?? null,
            'menu_path' => ($position === 'sub') ? ($data['menu_path'] ?? null) : null,
            'sub_code' => ($position === 'sub') ? (isset($data['sub_code']) && $data['sub_code'] !== '' ? (string)$data['sub_code'] : null) : null,
            'target' => $target,
            'start_date' => $this->normalizeDate($data['start_date'] ?? null),
            'end_date' => $this->normalizeDate($data['end_date'] ?? null),
            'sort_order' => isset($data['sort_order']) ? (int)$data['sort_order'] : 0,
            'is_active' => isset($data['is_active']) ? (int)$data['is_active'] : 1,
            'created_by' => $this->userId ?? null,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($payload['sort_order'] === 0) {
            $next = $this->db->query("SELECT COALESCE(MAX(sort_order),0)+1 AS nextval FROM {$this->table}")->first();
            $payload['sort_order'] = (int)($next->nextval ?? 1);
        }

        $cols = array_keys($payload);
        $placeholders = implode(', ', array_fill(0, count($cols), '?'));
        $sql = "INSERT INTO {$this->table} (" . implode(', ', $cols) . ") VALUES ({$placeholders})";
        $values = array_values($payload);

        $this->db->query($sql, $values);
        $id = $this->db->lastInsertId();
        $created = $this->db->query("SELECT * FROM {$this->table} WHERE id = ?", [$id])->first();
        $this->sendResponse(201, ['success' => true, 'message' => '메인이미지가 생성되었습니다.', 'data' => $created]);
    }

    public function put($id = null) {
        if ($id === null) { $id = $_GET['id'] ?? null; }
        if (!$id) { return $this->sendError('ID가 필요합니다.', [], 400); }

        $item = $this->db->query("SELECT * FROM {$this->table} WHERE id = ?", [(int)$id])->first();
        if (!$item) { return $this->sendError('메인이미지를 찾을 수 없습니다.', [], 404); }

        $data = $this->getRequestData();
        if (isset($data['position']) && !in_array($data['position'], ['main','sub'])) {
            unset($data['position']);
        }
        $dataTarget = $data['target'] ?? null;
        if ($dataTarget === null || !in_array($dataTarget, ['_self','_blank'])) {
            $data['target'] = '_self';
        }
        if (isset($data['media_type']) && !in_array($data['media_type'], ['image','video'])) {
            unset($data['media_type']);
        }
        $media = $this->resolveMedia($data, $item);
        if ($media['image_url'] === null && $media['video_url'] === null && !$item->image_url && !$item->video_url) {
            return $this->sendError('이미지 또는 영상 중 최소 하나는 유지되어야 합니다.', [], 422);
        }

        $fields = ['title','position','menu_path','sub_code','main_title','sub_title','description','image_url','video_url','media_type','link_url','target','start_date','end_date','is_active','sort_order'];
        $sets = [];$vals = [];
        foreach ($fields as $f) {
            if (array_key_exists($f, $data) || in_array($f, ['image_url','video_url','media_type'])) {
                $sets[] = "$f = ?";
                if (in_array($f, ['is_active','sort_order'])) {
                    $vals[] = isset($data[$f]) ? (int)$data[$f] : (int)$item->$f;
                } elseif (in_array($f, ['image_url','video_url','media_type'])) {
                    $vals[] = $media[$f] !== null ? $media[$f] : $item->$f;
                } elseif (in_array($f, ['start_date','end_date'])) {
                    $dateValue = array_key_exists($f, $data) ? $data[$f] : $item->$f;
                    $vals[] = $this->normalizeDate($dateValue);
                } elseif ($f === 'position') {
                    $vals[] = isset($data[$f]) ? $data[$f] : ($item->$f ?? 'main');
                } elseif ($f === 'sub_code') {
                    if (array_key_exists($f, $data)) {
                        $vals[] = ($data[$f] !== null && $data[$f] !== '') ? (string)$data[$f] : null;
                    } else {
                        $vals[] = ($item->position === 'sub') ? ($item->$f ?? null) : null;
                    }
                } elseif ($f === 'menu_path') {
                    if (isset($data['position']) && $data['position'] !== 'sub') {
                        $vals[] = null;
                    } elseif (array_key_exists($f, $data)) {
                        $vals[] = ($data[$f] !== null && $data[$f] !== '') ? (string)$data[$f] : null;
                    } else {
                        $vals[] = ($item->position === 'sub') ? ($item->$f ?? null) : null;
                    }
                } else {
                    $vals[] = $data[$f] ?? $item->$f;
                }
            }
        }
        $sets[] = 'updated_at = ?';
        $vals[] = date('Y-m-d H:i:s');
        $vals[] = (int)$id;
        if (empty($sets)) { return $this->sendError('변경할 내용이 없습니다.', [], 400); }
        $sql = "UPDATE {$this->table} SET ".implode(', ', $sets)." WHERE id = ?";
        $this->db->query($sql, $vals);
        $updated = $this->db->query("SELECT * FROM {$this->table} WHERE id = ?", [(int)$id])->first();
        $this->sendSuccess($updated, '메인이미지가 수정되었습니다.');
    }

    private function resolveMedia(array $data, $existing = null): array {
        $existingMediaType = is_object($existing) && isset($existing->media_type) ? $existing->media_type : 'image';
        $existingImage = is_object($existing) && isset($existing->image_url) ? $existing->image_url : null;
        $existingVideo = is_object($existing) && isset($existing->video_url) ? $existing->video_url : null;

        $type = $data['media_type'] ?? $existingMediaType;
        // 빈 문자열도 기존 값 유지하도록 수정
        $image = (isset($data['image_url']) && $data['image_url'] !== '') ? $data['image_url'] : $existingImage;
        $video = (isset($data['video_url']) && $data['video_url'] !== '') ? $data['video_url'] : $existingVideo;

        if (isset($data['media_type'])) {
            $type = in_array($data['media_type'], ['image', 'video']) ? $data['media_type'] : 'image';
        }

        if ($type === 'image') {
            return [
                'media_type' => 'image',
                'image_url' => $image,
                'video_url' => $existingVideo // 기존 video_url 유지 (null로 덮어쓰지 않음)
            ];
        }

        // video type
        if (!empty($video)) {
            return [
                'media_type' => 'video',
                'image_url' => $image,
                'video_url' => $video
            ];
        }

        // YouTube URL fallback (요구사항: mp4만 지원하므로 제거 고려)
        if (!empty($data['link_url']) && preg_match('/^(https?:\/\/)?(www\.)?(youtube\.com|youtu\.be)\//i', $data['link_url'])) {
            return [
                'media_type' => 'video',
                'image_url' => $image,
                'video_url' => $data['link_url']
            ];
        }

        // fallback: 기존 값 유지
        return [
            'media_type' => $type,
            'image_url' => $image,
            'video_url' => $existingVideo // 기존 video_url 유지
        ];
    }

    private function normalizeDate($value): ?string {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_string($value)) {
            $value = trim($value);
            if ($value === '') {
                return null;
            }
        }
        // incoming from datetime-local: YYYY-MM-DDTHH:MM
        if (is_string($value) && strpos($value, 'T') !== false) {
            $value = str_replace('T', ' ', $value) . ':00';
        }
        return $value;
    }

    private function ensureSchema(): void {
        if (self::$schemaEnsured) {
            return;
        }

        $pdo = Database::getInstance()->getConnection();
        $columns = [
            'position' => "ADD COLUMN `position` VARCHAR(50) NOT NULL DEFAULT 'main' AFTER `title`",
            'main_title' => "ADD COLUMN `main_title` VARCHAR(255) NULL AFTER `position`",
            'sub_title' => "ADD COLUMN `sub_title` VARCHAR(255) NULL AFTER `main_title`",
            'media_type' => "ADD COLUMN `media_type` ENUM('image','video') NOT NULL DEFAULT 'image' AFTER `description`",
            'video_url' => "ADD COLUMN `video_url` VARCHAR(512) NULL AFTER `image_url`",
            'menu_path' => "ADD COLUMN `menu_path` VARCHAR(255) NULL AFTER `link_url`",
            'sub_code' => "ADD COLUMN `sub_code` VARCHAR(20) NULL AFTER `menu_path`",
            'target' => "ADD COLUMN `target` VARCHAR(20) NOT NULL DEFAULT '_self' AFTER `link_url`"
        ];

        foreach ($columns as $name => $ddl) {
            if ($this->columnExists($name)) {
                continue;
            }
            try {
                $pdo->exec("ALTER TABLE `{$this->table}` {$ddl}");
            } catch (\PDOException $e) {
                if (!isset($e->errorInfo[0]) || $e->errorInfo[0] !== '42S21') {
                    throw $e;
                }
            }
        }

        self::$schemaEnsured = true;
    }

    private function columnExists(string $column): bool {
        try {
            $pdo = Database::getInstance()->getConnection();
            $quoted = $pdo->quote($column);
            $stmt = $pdo->query("SHOW COLUMNS FROM `{$this->table}` LIKE {$quoted}");
            return $stmt && $stmt->fetch() !== false;
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function delete($id = null) {
        if ($id === null) { $id = $_GET['id'] ?? null; }
        if (!$id) { return $this->sendError('ID가 필요합니다.', [], 400); }
        $exists = $this->db->query("SELECT id FROM {$this->table} WHERE id = ?", [(int)$id])->first();
        if (!$exists) { return $this->sendError('메인이미지를 찾을 수 없습니다.', [], 404); }
        $this->db->query("DELETE FROM {$this->table} WHERE id = ?", [(int)$id]);
        $this->sendSuccess(null, '메인이미지가 삭제되었습니다.');
    }
}
