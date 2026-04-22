<?php
/**
 * Menu API - Update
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
    $requiredFields = ['id', 'name'];
    $missingFields = [];
    
    foreach ($requiredFields as $field) {
        if (!isset($data[$field]) || (is_string($data[$field]) && trim($data[$field]) === '')) {
            $missingFields[] = $field;
        }
    }
    
    if (!empty($missingFields)) {
        $response['message'] = '필수 필드가 누락되었습니다: ' . implode(', ', $missingFields);
        http_response_code(400); // Bad Request
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    $menuId = (int)$data['id'];
    
    // Check if menu exists
    $checkStmt = $db->prepare("SELECT * FROM menus WHERE id = ?");
    $checkStmt->execute([$menuId]);
    $existingMenu = $checkStmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$existingMenu) {
        $response['message'] = '메뉴를 찾을 수 없습니다.';
        http_response_code(404); // Not Found
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // Prepare update data
    $updateData = [
        'id' => $menuId,
        'name' => trim($data['name']),
        'url' => !empty($data['url']) ? trim($data['url']) : null,
        'parent_id' => isset($data['parent_id']) ? (int)$data['parent_id'] : $existingMenu['parent_id'],
        'sort_order' => isset($data['sort_order']) ? (int)$data['sort_order'] : $existingMenu['sort_order'],
        'status' => in_array($data['status'] ?? '', ['active', 'inactive']) ? $data['status'] : $existingMenu['status'],
        'icon' => isset($data['icon']) ? trim($data['icon']) : $existingMenu['icon'],
        'is_admin' => isset($data['is_admin']) ? (int)$data['is_admin'] : $existingMenu['is_admin'],
        'is_login_required' => isset($data['is_login_required']) ? (int)$data['is_login_required'] : $existingMenu['is_login_required'],
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    // Validate parent_id (can't be self or a descendant)
    if ($updateData['parent_id'] == $menuId) {
        $response['message'] = '자기 자신을 상위 메뉴로 지정할 수 없습니다.';
        http_response_code(400);
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // Check if parent is a descendant (would create a loop)
    if ($updateData['parent_id']) {
        $descendantCheck = $db->prepare("
            WITH RECURSIVE menu_tree AS (
                SELECT id, parent_id FROM menus WHERE id = :parent_id
                UNION ALL
                SELECT m.id, m.parent_id FROM menus m
                JOIN menu_tree mt ON m.parent_id = mt.id
            )
            SELECT id FROM menu_tree WHERE id = :menu_id
        ");
        
        $descendantCheck->execute([
            'parent_id' => $updateData['parent_id'],
            'menu_id' => $menuId
        ]);
        
        if ($descendantCheck->fetch()) {
            $response['message'] = '상위 메뉴로 지정할 수 없는 메뉴입니다.';
            http_response_code(400);
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
            exit;
        }
        
        // Get parent level
        $parentStmt = $db->prepare("SELECT level FROM menus WHERE id = ?");
        $parentStmt->execute([$updateData['parent_id']]);
        $parentLevel = $parentStmt->fetchColumn();
        
        if ($parentLevel === false) {
            $response['message'] = '유효하지 않은 상위 메뉴입니다.';
            http_response_code(400);
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
            exit;
        }
        
        $updateData['level'] = $parentLevel + 1;
    } else {
        $updateData['level'] = 0;
    }
    
    // Check for duplicate menu name with same parent (excluding self)
    $duplicateStmt = $db->prepare("
        SELECT id FROM menus 
        WHERE name = ? 
        AND (parent_id = ? OR (parent_id IS NULL AND ? IS NULL))
        AND id != ?
    ");
    
    $duplicateStmt->execute([
        $updateData['name'], 
        $updateData['parent_id'], 
        $updateData['parent_id'],
        $menuId
    ]);
    
    if ($duplicateStmt->fetch()) {
        $response['message'] = '같은 이름의 메뉴가 이미 존재합니다.';
        http_response_code(409); // Conflict
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // Start transaction
    $db->beginTransaction();
    
    try {
        // If parent_id changed, we need to update children counts
        $oldParentId = $existingMenu['parent_id'] ?: null;
        $newParentId = $updateData['parent_id'] ?: null;
        
        // Build SET clause for the update
        $setClauses = [];
        $params = [];
        
        foreach ($updateData as $key => $value) {
            if ($key === 'id') continue;
            $setClauses[] = "$key = :$key";
        }
        
        $setClause = implode(', ', $setClauses);
        
        // Execute update
        $updateStmt = $db->prepare("UPDATE menus SET $setClause WHERE id = :id");
        
        // Bind parameters
        foreach ($updateData as $key => $value) {
            $paramType = is_int($value) ? PDO::PARAM_INT : 
                        (is_bool($value) ? PDO::PARAM_BOOL : 
                        (is_null($value) ? PDO::PARAM_NULL : PDO::PARAM_STR));
            $updateStmt->bindValue(":$key", $value, $paramType);
        }
        
        $updateStmt->execute();
        
        // Update children counts if parent changed
        if ($oldParentId != $newParentId) {
            // Decrement old parent's children count
            if ($oldParentId) {
                $decrStmt = $db->prepare("UPDATE menus SET children_count = GREATEST(0, children_count - 1) WHERE id = ?");
                $decrStmt->execute([$oldParentId]);
            }
            
            // Increment new parent's children count
            if ($newParentId) {
                $incrStmt = $db->prepare("UPDATE menus SET children_count = children_count + 1 WHERE id = ?");
                $incrStmt->execute([$newParentId]);
            }
            
            // Update levels of all descendants
            $updateLevelStmt = $db->prepare("
                WITH RECURSIVE menu_tree AS (
                    SELECT id, 0 as relative_level, :base_level as new_level
                    FROM menus
                    WHERE id = :menu_id
                    
                    UNION ALL
                    
                    SELECT m.id, 0, mt.new_level + 1
                    FROM menus m
                    JOIN menu_tree mt ON m.parent_id = mt.id
                    WHERE m.id != :menu_id  -- Prevent infinite loop in case of circular reference (shouldn't happen due to earlier check)
                )
                UPDATE menus m
                JOIN menu_tree mt ON m.id = mt.id
                SET m.level = mt.new_level
                WHERE m.id != :menu_id  -- Don't update the menu itself (already updated)
            ");
            
            $updateLevelStmt->execute([
                'base_level' => $updateData['level'],
                'menu_id' => $menuId
            ]);
        }
        
        // Commit transaction
        $db->commit();
        
        // Get the updated menu
        $getStmt = $db->prepare("SELECT * FROM menus WHERE id = ?");
        $getStmt->execute([$menuId]);
        $updatedMenu = $getStmt->fetch(PDO::FETCH_ASSOC);
        
        // Set response
        $response['success'] = true;
        $response['message'] = '메뉴가 성공적으로 수정되었습니다.';
        $response['data'] = [
            'id' => (int)$updatedMenu['id'],
            'name' => $updatedMenu['name'],
            'url' => $updatedMenu['url'],
            'parent_id' => $updatedMenu['parent_id'] ? (int)$updatedMenu['parent_id'] : null,
            'sort_order' => (int)$updatedMenu['sort_order'],
            'status' => $updatedMenu['status'],
            'icon' => $updatedMenu['icon'],
            'is_admin' => (bool)$updatedMenu['is_admin'],
            'is_login_required' => (bool)$updatedMenu['is_login_required'],
            'created_at' => $updatedMenu['created_at'],
            'updated_at' => $updatedMenu['updated_at']
        ];
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $db->rollBack();
        throw $e;
    }
    
} catch (PDOException $e) {
    // Database error
    $response['message'] = '데이터베이스 오류가 발생했습니다: ' . $e->getMessage();
    http_response_code(500);
    error_log('Menu update error: ' . $e->getMessage());
} catch (Exception $e) {
    // Other errors
    $response['message'] = '오류가 발생했습니다: ' . $e->getMessage();
    http_response_code(500);
    error_log('Error in menu update: ' . $e->getMessage());
}

// Return JSON response
echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>
