<?php
/**
 * Banner API Controller
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../config/Database.php';

class BannerController extends BaseController {
    protected $table = DB_PREFIX . 'banners';

    public function __construct() {
        parent::__construct();
        $this->allowedRoles = ['super', 'admin', 'editor'];
    }

    // GET /admin/api/banners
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

    // GET /admin/api/banners/{id}
    public function getOne($id) {
        $item = $this->db->query("SELECT * FROM {$this->table} WHERE id = ?", [(int)$id])->first();
        if (!$item) {
            return $this->sendError('배너를 찾을 수 없습니다.', [], 404);
        }
        $this->sendSuccess($item);
    }

    // POST /admin/api/banners
    public function post() {
        $data = $this->getRequestData();
        $rules = [
            'title' => 'required',
        ];
        $errors = $this->validate($data, $rules);
        if (!empty($errors)) {
            return $this->sendError('유효성 검증 오류입니다.', $errors, 422);
        }

        $payload = [
            'title' => trim($data['title']),
            'description' => $data['description'] ?? null,
            'image_url' => $data['image_url'] ?? null,
            'link_url' => $data['link_url'] ?? null,
            'target' => in_array(($data['target'] ?? '_self'), ['_self','_blank']) ? $data['target'] : '_self',
            'start_date' => !empty($data['start_date']) ? $data['start_date'] : null,
            'end_date' => !empty($data['end_date']) ? $data['end_date'] : null,
            'is_active' => isset($data['is_active']) ? (int)$data['is_active'] : 1,
            'sort_order' => isset($data['sort_order']) ? (int)$data['sort_order'] : 0,
            'menu_path' => $data['menu_path'] ?? null,
            'position' => $data['position'] ?? null,
            'created_by' => $this->userId ?? null,
            'created_at' => ($data['created_at'] ?? '') !== '' ? $data['created_at'] : date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        // If sort_order not specified, set next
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
        $this->sendResponse(201, ['success' => true, 'message' => '배너가 생성되었습니다.', 'data' => $created]);
    }

    // PUT /admin/api/banners/{id}
    public function put($id = null) {
        if ($id === null) {
            $id = $_GET['id'] ?? null;
        }
        if (!$id) {
            return $this->sendError('ID가 필요합니다.', [], 400);
        }

        $item = $this->db->query("SELECT * FROM {$this->table} WHERE id = ?", [(int)$id])->first();
        if (!$item) {
            return $this->sendError('배너를 찾을 수 없습니다.', [], 404);
        }

        $data = $this->getRequestData();
        $fields = [
            'title','description','image_url','link_url','target','start_date','end_date','is_active','sort_order','menu_path','position','created_at'
        ];
        $sets = [];
        $vals = [];
        foreach ($fields as $f) {
            if (array_key_exists($f, $data)) {
                $sets[] = "$f = ?";
                if (in_array($f, ['is_active','sort_order'])) {
                    $vals[] = (int)$data[$f];
                } elseif (in_array($f, ['start_date','end_date'])) {
                    $vals[] = !empty($data[$f]) ? $data[$f] : null;
                } else {
                    $vals[] = $data[$f];
                }
            }
        }
        $sets[] = 'updated_at = ?';
        $vals[] = date('Y-m-d H:i:s');
        $vals[] = (int)$id;

        if (empty($sets)) {
            return $this->sendError('변경할 내용이 없습니다.', [], 400);
        }

        $sql = "UPDATE {$this->table} SET " . implode(', ', $sets) . " WHERE id = ?";
        $this->db->query($sql, $vals);
        $updated = $this->db->query("SELECT * FROM {$this->table} WHERE id = ?", [(int)$id])->first();
        $this->sendSuccess($updated, '배너가 수정되었습니다.');
    }

    // DELETE /admin/api/banners/{id}
    public function delete($id = null) {
        if ($id === null) {
            $id = $_GET['id'] ?? null;
        }
        if (!$id) {
            return $this->sendError('ID가 필요합니다.', [], 400);
        }
        $exists = $this->db->query("SELECT id FROM {$this->table} WHERE id = ?", [(int)$id])->first();
        if (!$exists) {
            return $this->sendError('배너를 찾을 수 없습니다.', [], 404);
        }
        $this->db->query("DELETE FROM {$this->table} WHERE id = ?", [(int)$id]);
        $this->sendSuccess(null, '배너가 삭제되었습니다.');
    }
}
