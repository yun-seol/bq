<?php
/**
 * Menu API - Create
 */

// Set headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Include database configuration
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../config/Database.php';

// Initialize response array
$response = [
    'success' => false,
    'message' => '',
    'data' => null
];

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $response['message'] = 'Invalid request method';
    http_response_code(405); // Method Not Allowed
    echo json_encode($response, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // Get database connection
    $database = new Database();
    $db = $database->getConnection();
    
    // Get POST data
    $data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
    
    // Validate required fields
    $requiredFields = ['name'];
    $missingFields = [];
    
    foreach ($requiredFields as $field) {
        if (empty($data[$field])) {
            $missingFields[] = $field;
        }
    }
    
    if (!empty($missingFields)) {
        $response['message'] = '필수 필드가 누락되었습니다: ' . implode(', ', $missingFields);
        http_response_code(400); // Bad Request
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // Prepare menu data
    $menuData = [
        'name' => trim($data['name']),
        'url' => !empty($data['url']) ? trim($data['url']) : null,
        'parent_id' => !empty($data['parent_id']) ? (int)$data['parent_id'] : null,
        'sort_order' => isset($data['sort_order']) ? (int)$data['sort_order'] : 0,
        'status' => in_array($data['status'] ?? '', ['active', 'inactive']) ? $data['status'] : 'active',
        'icon' => !empty($data['icon']) ? trim($data['icon']) : null,
        'is_admin' => !empty($data['is_admin']) ? 1 : 0,
        'is_login_required' => !empty($data['is_login_required']) ? 1 : 0,
        'created_at' => date('Y-m-d H:i:s'),
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    // Validate parent_id
    if ($menuData['parent_id']) {
        $stmt = $db->prepare("SELECT id, level FROM menus WHERE id = ?");
        $stmt->execute([$menuData['parent_id']]);
        $parent = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$parent) {
            $response['message'] = '유효하지 않은 상위 메뉴입니다.';
            http_response_code(400);
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
            exit;
        }
        
        // Prevent deep nesting (max 2 levels)
        if ($parent['level'] >= 2) {
            $response['message'] = '메뉴는 최대 2단계까지 생성할 수 있습니다.';
            http_response_code(400);
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
            exit;
        }
        
        $menuData['level'] = $parent['level'] + 1;
    } else {
        $menuData['level'] = 0;
    }
    
    // Check for duplicate menu name with same parent
    $checkStmt = $db->prepare("SELECT id FROM menus WHERE name = ? AND (parent_id = ? OR (parent_id IS NULL AND ? IS NULL))");
    $checkStmt->execute([$menuData['name'], $menuData['parent_id'], $menuData['parent_id']]);
    
    if ($checkStmt->fetch()) {
        $response['message'] = '같은 이름의 메뉴가 이미 존재합니다.';
        http_response_code(409); // Conflict
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // If sort_order is 0, get the next available sort_order
    if ($menuData['sort_order'] === 0) {
        $sortStmt = $db->prepare("SELECT COALESCE(MAX(sort_order), 0) + 1 as next_sort FROM menus WHERE parent_id " . ($menuData['parent_id'] ? '= ?' : 'IS NULL'));
        $sortStmt->execute($menuData['parent_id'] ? [$menuData['parent_id']] : []);
        $menuData['sort_order'] = (int)$sortStmt->fetch(PDO::FETCH_COLUMN);
    }
    
    // Start transaction
    $db->beginTransaction();
    
    try {
        // Prepare SQL query
        $columns = implode(', ', array_keys($menuData));
        $placeholders = ':' . implode(', :', array_keys($menuData));
        $sql = "INSERT INTO menus ($columns) VALUES ($placeholders)";
        
        // Execute query
        $stmt = $db->prepare($sql);
        
        // Bind parameters
        foreach ($menuData as $key => $value) {
            $paramType = is_int($value) ? PDO::PARAM_INT : 
                        (is_bool($value) ? PDO::PARAM_BOOL : 
                        (is_null($value) ? PDO::PARAM_NULL : PDO::PARAM_STR));
            $stmt->bindValue(":$key", $value, $paramType);
        }
        
        $stmt->execute();
        $menuId = $db->lastInsertId();
        
        // Update children count for parent menu
        if ($menuData['parent_id']) {
            $updateStmt = $db->prepare("UPDATE menus SET children_count = children_count + 1 WHERE id = ?");
            $updateStmt->execute([$menuData['parent_id']]);
        }
        
        // Commit transaction
        $db->commit();
        
        // Get the created menu
        $getStmt = $db->prepare("SELECT * FROM menus WHERE id = ?");
        $getStmt->execute([$menuId]);
        $createdMenu = $getStmt->fetch(PDO::FETCH_ASSOC);
        
        // Set response
        $response['success'] = true;
        $response['message'] = '메뉴가 성공적으로 생성되었습니다.';
        $response['data'] = [
            'id' => (int)$createdMenu['id'],
            'name' => $createdMenu['name'],
            'url' => $createdMenu['url'],
            'parent_id' => $createdMenu['parent_id'] ? (int)$createdMenu['parent_id'] : null,
            'sort_order' => (int)$createdMenu['sort_order'],
            'status' => $createdMenu['status'],
            'icon' => $createdMenu['icon'],
            'is_admin' => (bool)$createdMenu['is_admin'],
            'is_login_required' => (bool)$createdMenu['is_login_required'],
            'created_at' => $createdMenu['created_at'],
            'updated_at' => $createdMenu['updated_at']
        ];
        
        http_response_code(201); // Created
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $db->rollBack();
        throw $e;
    }
    
} catch (PDOException $e) {
    // Database error
    $response['message'] = '데이터베이스 오류가 발생했습니다: ' . $e->getMessage();
    http_response_code(500);
    error_log('Menu creation error: ' . $e->getMessage());
} catch (Exception $e) {
    // Other errors
    $response['message'] = '오류가 발생했습니다: ' . $e->getMessage();
    http_response_code(500);
    error_log('Error in menu creation: ' . $e->getMessage());
}

// Return JSON response
echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>
