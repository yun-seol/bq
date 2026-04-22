<?php
/**
 * Menu API - Delete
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
    'deleted_ids' => []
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
    if (empty($data['id'])) {
        $response['message'] = '메뉴 ID가 필요합니다.';
        http_response_code(400); // Bad Request
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    $menuId = (int)$data['id'];
    
    // Start transaction
    $db->beginTransaction();
    
    try {
        // Get menu and all its descendants
        $getTreeStmt = $db->prepare("
            WITH RECURSIVE menu_tree AS (
                SELECT id, parent_id, children_count FROM menus WHERE id = :menu_id
                UNION ALL
                SELECT m.id, m.parent_id, m.children_count FROM menus m
                JOIN menu_tree mt ON m.parent_id = mt.id
            )
            SELECT id, parent_id, children_count FROM menu_tree
        ");
        
        $getTreeStmt->execute(['menu_id' => $menuId]);
        $menuTree = $getTreeStmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($menuTree)) {
            $response['message'] = '메뉴를 찾을 수 없습니다.';
            http_response_code(404); // Not Found
            echo json_encode($response, JSON_UNESCAPED_UNICODE);
            $db->rollBack();
            exit;
        }
        
        // Collect all menu IDs to be deleted
        $menuIds = array_column($menuTree, 'id');
        $response['deleted_ids'] = $menuIds;
        
        // Find parent IDs that need children count updates
        $parentIds = [];
        foreach ($menuTree as $menu) {
            if ($menu['parent_id']) {
                $parentIds[$menu['parent_id']] = true;
            }
        }
        $parentIds = array_keys($parentIds);
        
        // Delete menu and all its descendants
        $placeholders = rtrim(str_repeat('?,', count($menuIds)), ',');
        $deleteStmt = $db->prepare("DELETE FROM menus WHERE id IN ($placeholders)");
        $deleteStmt->execute($menuIds);
        
        // Update children counts for affected parents
        if (!empty($parentIds)) {
            $parentPlaceholders = rtrim(str_repeat('?,', count($parentIds)), ',');
            
            // Get current children counts for affected parents
            $countStmt = $db->prepare("
                SELECT parent_id, COUNT(*) as child_count 
                FROM menus 
                WHERE parent_id IN ($parentPlaceholders)
                GROUP BY parent_id
            ");
            $countStmt->execute($parentIds);
            $newCounts = $countStmt->fetchAll(PDO::FETCH_KEY_PAIR);
            
            // Update children counts
            $updateStmt = $db->prepare("UPDATE menus SET children_count = ? WHERE id = ?");
            foreach ($parentIds as $parentId) {
                $count = $newCounts[$parentId] ?? 0;
                $updateStmt->execute([$count, $parentId]);
            }
        }
        
        // Commit transaction
        $db->commit();
        
        $response['success'] = true;
        $response['message'] = '메뉴가 성공적으로 삭제되었습니다.';
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $db->rollBack();
        throw $e;
    }
    
} catch (PDOException $e) {
    // Database error
    $response['message'] = '데이터베이스 오류가 발생했습니다: ' . $e->getMessage();
    http_response_code(500);
    error_log('Menu deletion error: ' . $e->getMessage());
} catch (Exception $e) {
    // Other errors
    $response['message'] = '오류가 발생했습니다: ' . $e->getMessage();
    http_response_code(500);
    error_log('Error in menu deletion: ' . $e->getMessage());
}

// Return JSON response
echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>
