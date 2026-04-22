<?php
/**
 * Popup API Controller
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../config/Database.php';

class PopupController extends BaseController {
    protected $table = DB_PREFIX . 'popups';
    private static bool $columnsEnsured = false;

    public function __construct() {
        parent::__construct();
        $this->allowedRoles = ['super', 'admin', 'editor'];
        $this->ensureSchema();
    }

    // GET /admin/api/popups
    public function get() {
        try {
            // Ensure table exists to avoid 500 when first running without schema
            $this->ensureSchema();
            $params = $this->getPaginationParams();
            $page = $params['page'];
            $perPage = $params['per_page'];
            $offset = $params['offset'];

            $filters = [];
            $where = ' WHERE 1=1 ';
            if (isset($_GET['q']) && $_GET['q'] !== '') {
                $where .= " AND (title LIKE ?)";
                $q = '%' . $_GET['q'] . '%';
                $filters[] = $q;
            }
            if (isset($_GET['is_active']) && $_GET['is_active'] !== '') {
                $where .= " AND is_active = ?";
                $filters[] = (int)$_GET['is_active'];
            }

            $row = $this->db->query("SELECT COUNT(*) AS cnt FROM {$this->table} {$where}", $filters)->first();
            $total = (int)($row->cnt ?? 0);

            $items = $this->db->query(
                "SELECT * FROM {$this->table} {$where} ORDER BY id DESC LIMIT {$perPage} OFFSET {$offset}",
                $filters
            )->results();

            $this->sendSuccess($this->paginate($items, (int)$total, $page, $perPage));
        } catch (\Throwable $e) {
            $this->sendError('팝업 목록을 불러오는 중 오류가 발생했습니다.', ['detail' => $e->getMessage()], 500);
        }
    }

    private function ensureSchema() {
        try {
            // Try a light query first; if table exists ensure columns remain up to date
            $this->db->query("SELECT 1 FROM {$this->table} LIMIT 1");
            $this->ensureAutoIncrement();
            $this->ensureColumns();
            return;
        } catch (Exception $e) {
            // Create table similar to ensure_schema.php
            $sql = "CREATE TABLE IF NOT EXISTS `{$this->table}` (
                `id` INT NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(255) NOT NULL,
                `content` MEDIUMTEXT NULL,
                `image_url` VARCHAR(512) NULL,
                `link_url` VARCHAR(512) NULL,
                `width` INT NULL,
                `height` INT NULL,
                `position_x` INT NULL,
                `position_y` INT NULL,
                `start_date` DATETIME NULL,
                `end_date` DATETIME NULL,
                `is_show_close_button` TINYINT(1) NOT NULL DEFAULT 1,
                `is_show_today` TINYINT(1) NOT NULL DEFAULT 1,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `sort_order` INT NOT NULL DEFAULT 0,
                `created_by` INT NULL,
                `created_at` DATETIME NULL,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                INDEX (`is_active`),
                INDEX (`start_date`),
                INDEX (`end_date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";
            $pdo = Database::getInstance()->getConnection();
            $pdo->exec($sql);
            $this->ensureColumns();
        }
    }

    private function ensureAutoIncrement() {
        try {
            $pdo = Database::getInstance()->getConnection();
            // Check if id column has AUTO_INCREMENT
            $stmt = $pdo->query("SHOW COLUMNS FROM `{$this->table}` LIKE 'id'");
            $column = $stmt->fetch(\PDO::FETCH_ASSOC);
            
            if ($column && strpos($column['Extra'], 'auto_increment') === false) {
                // Add AUTO_INCREMENT to id column
                $pdo->exec("ALTER TABLE `{$this->table}` MODIFY `id` INT NOT NULL AUTO_INCREMENT");
            }
        } catch (\Throwable $e) {
            error_log("Error ensuring AUTO_INCREMENT: " . $e->getMessage());
        }
    }

    private function ensureColumns() {
        if (self::$columnsEnsured) {
            return;
        }

        $pdo = Database::getInstance()->getConnection();
        $columns = [
            'content' => "ADD COLUMN `content` MEDIUMTEXT NULL AFTER `title`",
            'image_url' => "ADD COLUMN `image_url` VARCHAR(512) NULL AFTER `content`",
            'link_url' => "ADD COLUMN `link_url` VARCHAR(512) NULL AFTER `image_url`",
            'width' => "ADD COLUMN `width` INT NULL AFTER `link_url`",
            'height' => "ADD COLUMN `height` INT NULL AFTER `width`",
            'position_x' => "ADD COLUMN `position_x` INT NULL AFTER `height`",
            'position_y' => "ADD COLUMN `position_y` INT NULL AFTER `position_x`",
            'start_date' => "ADD COLUMN `start_date` DATETIME NULL AFTER `position_y`",
            'end_date' => "ADD COLUMN `end_date` DATETIME NULL AFTER `start_date`",
            'is_show_close_button' => "ADD COLUMN `is_show_close_button` TINYINT(1) NOT NULL DEFAULT 1 AFTER `end_date`",
            'is_show_today' => "ADD COLUMN `is_show_today` TINYINT(1) NOT NULL DEFAULT 1 AFTER `is_show_close_button`",
            'is_active' => "ADD COLUMN `is_active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `is_show_today`",
            'sort_order' => "ADD COLUMN `sort_order` INT NOT NULL DEFAULT 0 AFTER `is_active`",
            'created_by' => "ADD COLUMN `created_by` INT NULL AFTER `sort_order`",
            'created_at' => "ADD COLUMN `created_at` DATETIME NULL AFTER `created_by`",
            'updated_at' => "ADD COLUMN `updated_at` DATETIME NULL AFTER `created_at`"
        ];

        foreach ($columns as $name => $ddl) {
            if ($this->columnExists($name)) {
                continue;
            }
            try {
                $pdo->exec("ALTER TABLE `{$this->table}` {$ddl}");
            } catch (\PDOException $e) {
                if ($e->errorInfo[0] !== '42S21') { // duplicate column
                    throw $e;
                }
            }
        }

        self::$columnsEnsured = true;
    }

    private function columnExists(string $column): bool {
        try {
            $pdo = Database::getInstance()->getConnection();
            $column = $pdo->quote($column);
            $stmt = $pdo->query("SHOW COLUMNS FROM `{$this->table}` LIKE {$column}");
            if (!$stmt) { return false; }
            return $stmt->fetch() !== false;
        } catch (\Throwable $e) {
            return false;
        }
    }

    // GET /admin/api/popups/{id}
    public function getOne($id) {
        $item = $this->db->query("SELECT * FROM {$this->table} WHERE id = ?", [(int)$id])->first();
        if (!$item) { return $this->sendError('팝업을 찾을 수 없습니다.', [], 404); }
        $this->sendSuccess($item);
    }

    // POST /admin/api/popups
    public function post() {
        $data = $this->getRequestData();
        $rules = ['title' => 'required'];
        $errors = $this->validate($data, $rules);
        if (!empty($errors)) { return $this->sendError('유효성 검증 오류입니다.', $errors, 422); }

        $payload = [
            'title' => trim($data['title']),
            'content' => $data['content'] ?? null,
            'image_url' => $data['image_url'] ?? null,
            'link_url' => $data['link_url'] ?? null,
            'width' => isset($data['width']) ? (int)$data['width'] : null,
            'height' => isset($data['height']) ? (int)$data['height'] : null,
            'position_x' => isset($data['position_x']) ? (int)$data['position_x'] : null,
            'position_y' => isset($data['position_y']) ? (int)$data['position_y'] : null,
            'start_date' => !empty($data['start_date']) ? $data['start_date'] : null,
            'end_date' => !empty($data['end_date']) ? $data['end_date'] : null,
            'is_show_close_button' => isset($data['is_show_close_button']) ? (int)$data['is_show_close_button'] : 1,
            'is_show_today' => isset($data['is_show_today']) ? (int)$data['is_show_today'] : 1,
            'is_active' => isset($data['is_active']) ? (int)$data['is_active'] : 1,
            'sort_order' => isset($data['sort_order']) ? (int)$data['sort_order'] : 0,
            'created_by' => $this->userId ?? null,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $cols = array_keys($payload);
        $placeholders = implode(', ', array_fill(0, count($cols), '?'));
        $sql = "INSERT INTO {$this->table} (" . implode(', ', $cols) . ") VALUES ({$placeholders})";
        $values = array_values($payload);

        try {
            $this->db->query($sql, $values);
            $id = $this->db->lastInsertId();
            $created = $this->db->query("SELECT * FROM {$this->table} WHERE id = ?", [$id])->first();
            $this->sendResponse(201, ['success' => true, 'message' => '팝업이 생성되었습니다.', 'data' => $created]);
        } catch (\PDOException $e) {
            error_log("Popup insert error: " . $e->getMessage());
            $this->sendError('팝업 생성 중 오류가 발생했습니다: ' . $e->getMessage(), [], 500);
        }
    }

    // PUT /admin/api/popups/{id}
    public function put($id = null) {
        if ($id === null) { $id = $_GET['id'] ?? null; }
        if (!$id) { return $this->sendError('ID가 필요합니다.', [], 400); }

        $item = $this->db->query("SELECT * FROM {$this->table} WHERE id = ?", [(int)$id])->first();
        if (!$item) { return $this->sendError('팝업을 찾을 수 없습니다.', [], 404); }

        $data = $this->getRequestData();
        $fields = ['title','content','image_url','link_url','width','height','position_x','position_y','start_date','end_date','is_show_close_button','is_show_today','is_active','created_at'];
        $sets=[];$vals=[];
        foreach ($fields as $f) {
            if (array_key_exists($f, $data)) {
                $sets[] = "$f = ?";
                if (in_array($f, ['width','height','position_x','position_y','is_show_close_button','is_show_today','is_active'])) $vals[] = (int)$data[$f]; else $vals[] = $data[$f];
            }
        }
        $sets[] = 'updated_at = ?';
        $vals[] = date('Y-m-d H:i:s');
        $vals[] = (int)$id;
        if (empty($sets)) { return $this->sendError('변경할 내용이 없습니다.', [], 400); }

        $sql = "UPDATE {$this->table} SET ".implode(', ', $sets)." WHERE id = ?";
        $this->db->query($sql, $vals);
        $updated = $this->db->query("SELECT * FROM {$this->table} WHERE id = ?", [(int)$id])->first();
        $this->sendSuccess($updated, '팝업이 수정되었습니다.');
    }

    // DELETE /admin/api/popups/{id}
    public function delete($id = null) {
        if ($id === null) { $id = $_GET['id'] ?? null; }
        if (!$id) { return $this->sendError('ID가 필요합니다.', [], 400); }
        $exists = $this->db->query("SELECT id FROM {$this->table} WHERE id = ?", [(int)$id])->first();
        if (!$exists) { return $this->sendError('팝업을 찾을 수 없습니다.', [], 404); }
        $this->db->query("DELETE FROM {$this->table} WHERE id = ?", [(int)$id]);
        $this->sendSuccess(null, '팝업이 삭제되었습니다.');
    }
}
