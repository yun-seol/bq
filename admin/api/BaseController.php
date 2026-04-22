<?php
/**
 * Base API Controller
 * 
 * Provides common functionality for all API controllers
 */

class BaseController {
    protected $db;
    protected $requestMethod;
    protected $userId;
    protected $userRole;
    protected $allowedRoles = [];
    protected $requireAuth = true;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->requestMethod = $_SERVER['REQUEST_METHOD'];
        $this->authenticate();
    }
    
    /**
     * Handle the request and call the appropriate method based on HTTP method
     */
    public function handleRequest() {
        try {
            // Check if user is authenticated and has required role
            if ($this->requireAuth && !$this->isAuthorized()) {
                $this->sendResponse(403, [
                    'success' => false,
                    'message' => '권한이 없습니다.'
                ]);
                return;
            }
            
            // Call the appropriate method based on HTTP method
            $method = strtolower($this->requestMethod);
            if (method_exists($this, $method)) {
                $this->$method();
            } else {
                $this->sendResponse(405, [
                    'success' => false,
                    'message' => '허용되지 않은 메소드입니다.'
                ]);
            }
            
        } catch (Exception $e) {
            error_log('API Error: ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine());
            $this->sendResponse(500, [
                'success' => false,
                'message' => '서버 오류가 발생했습니다.',
                'error' => $e->getMessage()
            ]);
        }
    }
    
    /**
     * Authenticate the user
     */
    protected function authenticate() {
        if (!$this->requireAuth) {
            return true;
        }
        
        // Check for API key in headers
        $apiKey = $_SERVER['HTTP_X_API_KEY'] ?? null;
        
        if (!$apiKey) {
            // Check for API key in query string (for GET requests)
            $apiKey = $_GET['api_key'] ?? null;
        }
        
        if (!$apiKey) {
            // Check for session-based authentication
            if (session_status() !== PHP_SESSION_ACTIVE) { @session_start(); }
            // 1) Admin panel Auth.php uses 'admin_user'
            if (isset($_SESSION['admin_user'])) {
                $u = $_SESSION['admin_user'];
                if (is_array($u)) { $u = (object)$u; }
                // expected fields: id, role (Auth.php/DB: botanical_admins)
                if (!empty($u->id)) { $this->userId = (int)$u->id; }
                if (!empty($u->role)) { $this->userRole = (string)$u->role; }
                if ($this->userId) { return true; }
            }
            // 2) Legacy fallback keys
            if (isset($_SESSION['user_id']) && isset($_SESSION['user_role'])) {
                $this->userId = $_SESSION['user_id'];
                $this->userRole = $_SESSION['user_role'];
                return true;
            }
            // no auth
            $this->sendResponse(401, [
                'success' => false,
                'message' => '인증이 필요합니다.'
            ]);
            exit;
        }
        
        // Validate API key
        $user = $this->db->query("SELECT id, role FROM " . DB_PREFIX . "admins WHERE api_key = ? AND status = 'active' LIMIT 1", [$apiKey])->first();
        
        if (!$user) {
            $this->sendResponse(401, [
                'success' => false,
                'message' => '유효하지 않은 API 키입니다.'
            ]);
            exit;
        }
        
        $this->userId = $user->id;
        $this->userRole = $user->role;
        
        return true;
    }
    
    /**
     * Check if the authenticated user has the required role
     */
    protected function isAuthorized() {
        if (empty($this->allowedRoles)) {
            return true;
        }
        
        return in_array($this->userRole, $this->allowedRoles);
    }
    
    /**
     * Get request data based on content type
     */
    protected function getRequestData() {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        
        if (strpos($contentType, 'application/json') !== false) {
            $data = json_decode(file_get_contents('php://input'), true);
            return $data ?? [];
        }
        
        return $_REQUEST;
    }
    
    /**
     * Validate request data against rules
     */
    protected function validate($data, $rules) {
        $errors = [];
        
        foreach ($rules as $field => $rule) {
            $rulesArray = explode('|', $rule);
            $value = $data[$field] ?? null;
            
            foreach ($rulesArray as $r) {
                $r = trim($r);
                
                // Required validation
                if ($r === 'required' && (is_null($value) || $value === '')) {
                    $errors[$field] = "$field 필드는 필수입니다.";
                    break;
                }
                
                // Email validation
                if ($r === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $errors[$field] = "유효한 이메일 주소를 입력해주세요.";
                    break;
                }
                
                // Numeric validation
                if ($r === 'numeric' && !is_numeric($value)) {
                    $errors[$field] = "$field 필드는 숫자여야 합니다.";
                    break;
                }
                
                // Min length validation
                if (strpos($r, 'min:') === 0) {
                    $min = (int) substr($r, 4);
                    if (strlen($value) < $min) {
                        $errors[$field] = "$field 필드는 최소 $min 자 이상이어야 합니다.";
                        break;
                    }
                }
                
                // Max length validation
                if (strpos($r, 'max:') === 0) {
                    $max = (int) substr($r, 4);
                    if (strlen($value) > $max) {
                        $errors[$field] = "$field 필드는 최대 $max 자 이하여야 합니다.";
                        break;
                    }
                }
                
                // Custom validation for specific fields
                if ($r === 'unique:admins' && $this->isValueExists('admins', $field, $value)) {
                    $errors[$field] = "이미 사용 중인 $field 입니다.";
                    break;
                }
            }
        }
        
        return $errors;
    }
    
    /**
     * Check if a value exists in a table
     */
    protected function isValueExists($table, $field, $value, $excludeId = null) {
        $query = "SELECT COUNT(*) as count FROM " . DB_PREFIX . "$table WHERE $field = ?";
        $params = [$value];
        
        if ($excludeId) {
            $query .= " AND id != ?";
            $params[] = $excludeId;
        }
        
        $result = $this->db->query($query, $params)->first();
        return $result && $result->count > 0;
    }
    
    /**
     * Send JSON response
     */
    protected function sendResponse($statusCode, $data) {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
    }
    
    /**
     * Send success response
     */
    protected function sendSuccess($data = null, $message = '성공적으로 처리되었습니다.') {
        $response = [
            'success' => true,
            'message' => $message
        ];
        
        if (!is_null($data)) {
            $response['data'] = $data;
        }
        
        $this->sendResponse(200, $response);
    }
    
    /**
     * Send error response
     */
    protected function sendError($message = '오류가 발생했습니다.', $errors = [], $statusCode = 400) {
        $response = [
            'success' => false,
            'message' => $message
        ];
        
        if (!empty($errors)) {
            $response['errors'] = $errors;
        }
        
        $this->sendResponse($statusCode, $response);
    }
    
    /**
     * Get pagination parameters from request
     */
    protected function getPaginationParams() {
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $perPage = isset($_GET['per_page']) ? max(1, (int)$_GET['per_page']) : 10;
        $offset = ($page - 1) * $perPage;
        
        return [
            'page' => $page,
            'per_page' => $perPage,
            'offset' => $offset
        ];
    }
    
    /**
     * Format paginated response
     */
    protected function paginate($items, $total, $page, $perPage) {
        return [
            'data' => $items,
            'pagination' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => ceil($total / $perPage),
                'from' => ($page - 1) * $perPage + 1,
                'to' => min($page * $perPage, $total)
            ]
        ];
    }
}
