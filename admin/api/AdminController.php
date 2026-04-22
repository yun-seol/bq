<?php
/**
 * Admin API Controller
 * 
 * Handles admin user management
 */

require_once __DIR__ . '/BaseController.php';

class AdminController extends BaseController {
    protected $allowedRoles = ['super', 'admin'];
    
    /**
     * Get list of admin users with pagination
     */
    public function get() {
        // Get pagination parameters
        $params = $this->getPaginationParams();
        $page = $params['page'];
        $perPage = $params['per_page'];
        $offset = $params['offset'];
        
        // Build query
        $query = "SELECT id, username, name, email, role, status, last_login, created_at 
                 FROM " . DB_PREFIX . "admins 
                 WHERE 1=1";
        $countQuery = "SELECT COUNT(*) as total FROM " . DB_PREFIX . "admins WHERE 1=1";
        $queryParams = [];
        
        // Add search filter
        $search = $_GET['search'] ?? '';
        if ($search) {
            $query .= " AND (username LIKE ? OR name LIKE ? OR email LIKE ?)";
            $countQuery .= " AND (username LIKE ? OR name LIKE ? OR email LIKE ?)";
            $searchTerm = "%$search%";
            $queryParams = array_merge($queryParams, [$searchTerm, $searchTerm, $searchTerm]);
        }
        
        // Add role filter
        $role = $_GET['role'] ?? '';
        if ($role && in_array($role, ['super', 'admin', 'editor'])) {
            $query .= " AND role = ?";
            $countQuery .= " AND role = ?";
            $queryParams[] = $role;
        }
        
        // Add status filter
        $status = $_GET['status'] ?? '';
        if ($status && in_array($status, ['active', 'inactive', 'suspended'])) {
            $query .= " AND status = ?";
            $countQuery .= " AND status = ?";
            $queryParams[] = $status;
        }
        
        // Add sorting
        $sortField = in_array($_GET['sort'] ?? '', ['username', 'name', 'email', 'role', 'status', 'last_login', 'created_at']) 
            ? $_GET['sort'] 
            : 'id';
        $sortOrder = strtoupper($_GET['order'] ?? '') === 'ASC' ? 'ASC' : 'DESC';
        $query .= " ORDER BY $sortField $sortOrder";
        
        // Add pagination
        $query .= " LIMIT ? OFFSET ?";
        $countParams = $queryParams;
        $queryParams = array_merge($queryParams, [$perPage, $offset]);
        
        // Get total count
        $totalResult = $this->db->query($countQuery, $countParams)->first();
        $total = $totalResult ? (int)$totalResult->total : 0;
        
        // Get paginated results
        $admins = $this->db->query($query, $queryParams)->results();
        
        // Format response
        $response = $this->paginate($admins, $total, $page, $perPage);
        $this->sendSuccess($response);
    }
    
    /**
     * Get a single admin by ID
     */
    public function getOne($id) {
        $admin = $this->db->query(
            "SELECT id, username, name, email, role, status, last_login, last_ip, created_at, updated_at 
             FROM " . DB_PREFIX . "admins 
             WHERE id = ? LIMIT 1", 
            [$id]
        )->first();
        
        if (!$admin) {
            $this->sendError('관리자를 찾을 수 없습니다.', [], 404);
        }
        
        $this->sendSuccess($admin);
    }
    
    /**
     * Create a new admin user
     */
    public function post() {
        // Only super admins can create other admins
        if ($this->userRole !== 'super') {
            $this->sendError('권한이 없습니다.', [], 403);
        }
        
        $data = $this->getRequestData();
        
        // Validate input
        $rules = [
            'username' => 'required|min:4|max:50|unique:admins',
            'password' => 'required|min:6|max:100',
            'name' => 'required|max:100',
            'email' => 'required|email|max:100|unique:admins',
            'role' => 'required|in:admin,editor',
            'status' => 'in:active,inactive,suspended'
        ];
        
        $errors = $this->validate($data, $rules);
        if (!empty($errors)) {
            $this->sendError('유효성 검사 실패', $errors, 422);
        }
        
        // Hash password
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        
        // Prepare admin data
        $adminData = [
            'username' => $data['username'],
            'password' => $hashedPassword,
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'status' => $data['status'] ?? 'active',
            'last_ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Generate API key
        $adminData['api_key'] = $this->generateApiKey();
        
        // Insert into database
        $this->db->beginTransaction();
        
        try {
            $adminId = $this->db->insert('admins', $adminData);
            
            // Log the action
            $this->logAdminAction('create', $adminId, $adminData);
            
            $this->db->commit();
            
            // Get the created admin
            $admin = $this->db->query(
                "SELECT id, username, name, email, role, status, last_login, created_at 
                 FROM " . DB_PREFIX . "admins 
                 WHERE id = ? LIMIT 1", 
                [$adminId]
            )->first();
            
            $this->sendSuccess($admin, '관리자가 성공적으로 생성되었습니다.', 201);
            
        } catch (Exception $e) {
            $this->db->rollBack();
            $this->sendError('관리자 생성 중 오류가 발생했습니다: ' . $e->getMessage());
        }
    }
    
    /**
     * Update an existing admin user
     */
    public function put($id) {
        // Only super admins can update other admins
        if ($this->userRole !== 'super' && (int)$id !== (int)$this->userId) {
            $this->sendError('권한이 없습니다.', [], 403);
        }
        
        $data = $this->getRequestData();
        
        // Get existing admin
        $admin = $this->db->query(
            "SELECT * FROM " . DB_PREFIX . "admins WHERE id = ? LIMIT 1", 
            [$id]
        )->first();
        
        if (!$admin) {
            $this->sendError('관리자를 찾을 수 없습니다.', [], 404);
        }
        
        // Validate input
        $rules = [
            'username' => 'required|min:4|max:50|unique:admins,id,' . $id,
            'name' => 'required|max:100',
            'email' => 'required|email|max:100|unique:admins,id,' . $id,
            'status' => 'in:active,inactive,suspended'
        ];
        
        // Only super admins can change roles
        if ($this->userRole === 'super' && isset($data['role'])) {
            $rules['role'] = 'required|in:super,admin,editor';
        }
        
        // Only include password in validation if it's being updated
        if (!empty($data['password'])) {
            $rules['password'] = 'min:6|max:100';
        }
        
        $errors = $this->validate($data, $rules);
        if (!empty($errors)) {
            $this->sendError('유효성 검사 실패', $errors, 422);
        }
        
        // Prepare update data
        $updateData = [
            'username' => $data['username'],
            'name' => $data['name'],
            'email' => $data['email'],
            'status' => $data['status'] ?? $admin->status,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Only update role if user is super admin
        if ($this->userRole === 'super' && isset($data['role'])) {
            $updateData['role'] = $data['role'];
        }
        
        // Update password if provided
        if (!empty($data['password'])) {
            $updateData['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        
        // Update in database
        $this->db->beginTransaction();
        
        try {
            $this->db->update('admins', $updateData, ['id' => $id]);
            
            // Log the action
            $this->logAdminAction('update', $id, $updateData);
            
            $this->db->commit();
            
            // Get the updated admin
            $admin = $this->db->query(
                "SELECT id, username, name, email, role, status, last_login, created_at 
                 FROM " . DB_PREFIX . "admins 
                 WHERE id = ? LIMIT 1", 
                [$id]
            )->first();
            
            $this->sendSuccess($admin, '관리자 정보가 성공적으로 업데이트되었습니다.');
            
        } catch (Exception $e) {
            $this->db->rollBack();
            $this->sendError('관리자 업데이트 중 오류가 발생했습니다: ' . $e->getMessage());
        }
    }
    
    /**
     * Delete an admin user
     */
    public function delete($id) {
        // Only super admins can delete other admins
        if ($this->userRole !== 'super') {
            $this->sendError('권한이 없습니다.', [], 403);
        }
        
        // Prevent deleting yourself
        if ((int)$id === (int)$this->userId) {
            $this->sendError('자기 자신을 삭제할 수 없습니다.', [], 400);
        }
        
        // Get existing admin
        $admin = $this->db->query(
            "SELECT * FROM " . DB_PREFIX . "admins WHERE id = ? LIMIT 1", 
            [$id]
        )->first();
        
        if (!$admin) {
            $this->sendError('관리자를 찾을 수 없습니다.', [], 404);
        }
        
        // Prevent deleting the last super admin
        if ($admin->role === 'super') {
            $superAdminCount = $this->db->query(
                "SELECT COUNT(*) as count FROM " . DB_PREFIX . "admins WHERE role = 'super'"
            )->first()->count;
            
            if ($superAdminCount <= 1) {
                $this->sendError('최소 한 명의 슈퍼 관리자가 필요합니다.', [], 400);
            }
        }
        
        // Delete from database
        $this->db->beginTransaction();
        
        try {
            // Log the action before deleting
            $this->logAdminAction('delete', $id, (array)$admin);
            
            // Delete the admin
            $this->db->delete('admins', ['id' => $id]);
            
            // Delete related data (e.g., sessions, logs)
            $this->db->query("DELETE FROM " . DB_PREFIX . "sessions WHERE user_id = ?", [$id]);
            
            $this->db->commit();
            
            $this->sendSuccess(null, '관리자가 성공적으로 삭제되었습니다.');
            
        } catch (Exception $e) {
            $this->db->rollBack();
            $this->sendError('관리자 삭제 중 오류가 발생했습니다: ' . $e->getMessage());
        }
    }
    
    /**
     * Generate a random API key
     */
    private function generateApiKey() {
        return bin2hex(random_bytes(32));
    }
    
    /**
     * Log admin actions
     */
    private function logAdminAction($action, $adminId, $data) {
        $logData = [
            'admin_id' => $this->userId,
            'action' => $action,
            'target_id' => $adminId,
            'target_type' => 'admin',
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'data' => json_encode($data),
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $this->db->insert('admin_logs', $logData);
    }
}

// Handle the request
$controller = new AdminController();
$controller->handleRequest();
