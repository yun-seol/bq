<?php
/**
 * Event API Controller
 */

require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../config/Database.php';

class EventController extends BaseController {
    protected $table = DB_PREFIX . 'events';

    public function __construct() {
        parent::__construct();
        $this->allowedRoles = ['super','admin','editor'];
    }

    // GET /admin/api/events
    public function get() {
        $p = $this->getPaginationParams();
        $filters = [];
        $where = ' WHERE 1=1 ';
        if (!empty($_GET['q'])) {
            $where .= ' AND (title LIKE ? OR description LIKE ? OR content LIKE ?)';
            $q = '%' . $_GET['q'] . '%';
            $filters[] = $q; $filters[] = $q; $filters[] = $q;
        }
        if (isset($_GET['is_active']) && $_GET['is_active'] !== '') {
            $where .= ' AND is_active = ?';
            $filters[] = (int)$_GET['is_active'];
        }
        if (!empty($_GET['from'])) {
            $where .= ' AND start_date >= ?';
            $filters[] = $_GET['from'];
        }
        if (!empty($_GET['to'])) {
            $where .= ' AND end_date <= ?';
            $filters[] = $_GET['to'];
        }
        $row = $this->db->query("SELECT COUNT(*) cnt FROM {$this->table} {$where}", $filters)->first();
        $total = (int)($row->cnt ?? 0);
        $items = $this->db->query(
            "SELECT * FROM {$this->table} {$where} ORDER BY start_date DESC, id DESC LIMIT {$p['per_page']} OFFSET {$p['offset']}",
            $filters
        )->results();
        $this->sendSuccess($this->paginate($items, $total, $p['page'], $p['per_page']));
    }

    // GET /admin/api/events/{id}
    public function getOne($id) {
        $item = $this->db->query("SELECT * FROM {$this->table} WHERE id = ?", [(int)$id])->first();
        if (!$item) return $this->sendError('이벤트를 찾을 수 없습니다.', [], 404);
        $this->sendSuccess($item);
    }

    // POST /admin/api/events
    public function post() {
        $data = $this->getRequestData();
        $rules = ['title' => 'required', 'start_date' => 'required', 'end_date' => 'required'];
        $errors = $this->validate($data, $rules);
        if (!empty($errors)) return $this->sendError('유효성 검증 오류입니다.', $errors, 422);

        $payload = [
            'title' => trim($data['title']),
            'description' => $data['description'] ?? null,
            'content' => $data['content'] ?? null,
            'image_url' => $data['image_url'] ?? null,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'is_featured' => isset($data['is_featured']) ? (int)$data['is_featured'] : 0,
            'is_active' => isset($data['is_active']) ? (int)$data['is_active'] : 1,
            'view_count' => 0,
            'created_by' => $this->userId ?? null,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        $cols = array_keys($payload);
        $placeholders = implode(', ', array_fill(0, count($cols), '?'));
        $this->db->query("INSERT INTO {$this->table} (".implode(', ',$cols).") VALUES ({$placeholders})", array_values($payload));
        $id = $this->db->lastInsertId();
        $created = $this->db->query("SELECT * FROM {$this->table} WHERE id = ?", [$id])->first();
        $this->sendResponse(201, ['success'=>true,'message'=>'이벤트가 생성되었습니다.','data'=>$created]);
    }

    // PUT /admin/api/events/{id}
    public function put($id = null) {
        if ($id === null) { $id = $_GET['id'] ?? null; }
        if (!$id) return $this->sendError('ID가 필요합니다.', [], 400);
        $item = $this->db->query("SELECT * FROM {$this->table} WHERE id = ?", [(int)$id])->first();
        if (!$item) return $this->sendError('이벤트를 찾을 수 없습니다.', [], 404);

        $data = $this->getRequestData();
        $fields = ['title','description','content','image_url','start_date','end_date','is_featured','is_active'];
        $sets=[];$vals=[];
        foreach ($fields as $f) {
            if (array_key_exists($f, $data)) {
                $sets[] = "$f = ?";
                if (in_array($f, ['is_featured','is_active'])) {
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
        if (empty($sets)) return $this->sendError('변경할 내용이 없습니다.', [], 400);
        $this->db->query("UPDATE {$this->table} SET ".implode(', ',$sets)." WHERE id = ?", $vals);
        $updated = $this->db->query("SELECT * FROM {$this->table} WHERE id = ?", [(int)$id])->first();
        $this->sendSuccess($updated, '이벤트가 수정되었습니다.');
    }

    // DELETE /admin/api/events/{id}
    public function delete($id = null) {
        if ($id === null) { $id = $_GET['id'] ?? null; }
        if (!$id) return $this->sendError('ID가 필요합니다.', [], 400);
        $exists = $this->db->query("SELECT id FROM {$this->table} WHERE id = ?", [(int)$id])->first();
        if (!$exists) return $this->sendError('이벤트를 찾을 수 없습니다.', [], 404);
        $this->db->query("DELETE FROM {$this->table} WHERE id = ?", [(int)$id]);
        $this->sendSuccess(null, '이벤트가 삭제되었습니다.');
    }
}
