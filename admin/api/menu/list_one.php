<?php
/**
 * Menu API - Get Single Menu
 */

// Set headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Include database configuration
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';

// Initialize response array
$response = [
    'success' => false,
    'message' => '',
    'data' => null
];

try {
    // Get database connection
    $db = Database::getInstance()->getConnection();
    
    // Get menu ID from request
    $menuId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    
    if (!$menuId) {
        $response['message'] = '메뉴 ID가 필요합니다.';
        http_response_code(400); // Bad Request
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // Prepare and execute query
    $query = "
        SELECT 
            m.*,
            parent.name as parent_name
        FROM menus m
        LEFT JOIN menus parent ON m.parent_id = parent.id
        WHERE m.id = ?
    ";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$menuId]);
    $menu = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$menu) {
        $response['message'] = '메뉴를 찾을 수 없습니다.';
        http_response_code(404); // Not Found
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
    
    // Format response data
    $formattedMenu = [
        'id' => (int)$menu['id'],
        'name' => $menu['name'],
        'url' => $menu['url'],
        'parent_id' => $menu['parent_id'] ? (int)$menu['parent_id'] : null,
        'parent_name' => $menu['parent_name'],
        'sort_order' => (int)$menu['sort_order'],
        'status' => $menu['status'],
        'icon' => $menu['icon'],
        'is_admin' => (bool)$menu['is_admin'],
        'is_login_required' => (bool)$menu['is_login_required'],
        'level' => (int)$menu['level'],
        'children_count' => (int)$menu['children_count'],
        'created_at' => $menu['created_at'],
        'updated_at' => $menu['updated_at']
    ];
    
    // Get breadcrumbs (path to this menu)
    $breadcrumbs = [];
    if ($menu['parent_id']) {
        $breadcrumbStmt = $db->prepare("
            WITH RECURSIVE menu_path AS (
                SELECT id, parent_id, name, 0 as level
                FROM menus
                WHERE id = :menu_id
                
                UNION ALL
                
                SELECT m.id, m.parent_id, m.name, mp.level - 1
                FROM menus m
                JOIN menu_path mp ON m.id = mp.parent_id
            )
            SELECT id, name FROM menu_path
            WHERE id != :menu_id
            ORDER BY level
        ");
        
        $breadcrumbStmt->execute(['menu_id' => $menuId]);
        $breadcrumbs = $breadcrumbStmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    $formattedMenu['breadcrumbs'] = array_map(function($item) {
        return [
            'id' => (int)$item['id'],
            'name' => $item['name']
        ];
    }, $breadcrumbs);
    
    // Get children (immediate children only)
    $childrenStmt = $db->prepare("
        SELECT id, name, url, status, sort_order, icon, is_admin, is_login_required
        FROM menus
        WHERE parent_id = ?
        ORDER BY sort_order, name
    ");
    
    $childrenStmt->execute([$menuId]);
    $children = $childrenStmt->fetchAll(PDO::FETCH_ASSOC);
    
    $formattedMenu['children'] = array_map(function($child) {
        return [
            'id' => (int)$child['id'],
            'name' => $child['name'],
            'url' => $child['url'],
            'status' => $child['status'],
            'sort_order' => (int)$child['sort_order'],
            'icon' => $child['icon'],
            'is_admin' => (bool)$child['is_admin'],
            'is_login_required' => (bool)$child['is_login_required']
        ];
    }, $children);
    
    // Set response
    $response['success'] = true;
    $response['data'] = $formattedMenu;
    
} catch (PDOException $e) {
    // Database error
    $response['message'] = '데이터베이스 오류가 발생했습니다: ' . $e->getMessage();
    http_response_code(500);
    error_log('Menu fetch error: ' . $e->getMessage());
} catch (Exception $e) {
    // Other errors
    $response['message'] = '오류가 발생했습니다: ' . $e->getMessage();
    http_response_code(500);
    error_log('Error in menu fetch: ' . $e->getMessage());
}

// Return JSON response
echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>
