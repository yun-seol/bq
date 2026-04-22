<?php
/**
 * Menu API - List
 */

// Set headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Include database configuration (admin)
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';

// Initialize response array
$response = [
    'success' => false,
    'message' => '',
    'data' => [],
    'pagination' => []
];

try {
    // Get database connection (PDO)
    $db = Database::getInstance()->getConnection();
    
    // Get query parameters
    $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
    $perPage = isset($_GET['per_page']) ? (int)$_GET['per_page'] : 10;
    $search = isset($_GET['search']) ? trim($_GET['search']) : '';
    $status = isset($_GET['status']) ? $_GET['status'] : '';
    
    // Validate page and per_page
    $page = max(1, $page);
    $perPage = max(1, min(100, $perPage)); // Limit to 100 items per page
    $offset = ($page - 1) * $perPage;
    
    // Build base query
    $query = "SELECT m.* 
              FROM `" . DB_PREFIX . "menus` m 
              WHERE 1=1";
    
    $params = [];
    $types = '';
    
    // Add search condition
    if (!empty($search)) {
        $query .= " AND (m.name LIKE ? OR m.url LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $types .= 'ss';
    }
    
    // Add status filter
    if (in_array($status, ['active', 'inactive'])) {
        $query .= " AND m.status = ?";
        $params[] = $status;
        $types .= 's';
    }
    
    // Get total count
    $countQuery = "SELECT COUNT(*) as total FROM `" . DB_PREFIX . "menus` m WHERE 1=1" . 
                 (!empty($search) ? " AND (m.name LIKE ? OR m.url LIKE ?)" : "") .
                 (in_array($status, ['active', 'inactive']) ? " AND m.status = ?" : "");
    
    $countStmt = $db->prepare($countQuery);
    
    // Bind parameters for count query
    $paramIndex = 1;
    if (!empty($search)) {
        $countStmt->bindValue($paramIndex++, "%$search%", PDO::PARAM_STR);
        $countStmt->bindValue($paramIndex++, "%$search%", PDO::PARAM_STR);
    }
    if (in_array($status, ['active', 'inactive'])) {
        $countStmt->bindValue($paramIndex, $status, PDO::PARAM_STR);
    }
    
    $countStmt->execute();
    $totalItems = (int)$countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    $totalPages = ceil($totalItems / $perPage);
    
    // Add sorting and pagination to main query
    $query .= " LIMIT ? OFFSET ?";
    $params[] = $perPage;
    $params[] = $offset;
    $types .= 'ii';
    
    // Prepare and execute main query
    $stmt = $db->prepare($query);
    
    // Bind parameters for main query
    $paramIndex = 1;
    if (!empty($search)) {
        $stmt->bindValue($paramIndex++, "%$search%", PDO::PARAM_STR);
        $stmt->bindValue($paramIndex++, "%$search%", PDO::PARAM_STR);
    }
    if (in_array($status, ['active', 'inactive'])) {
        $stmt->bindValue($paramIndex++, $status, PDO::PARAM_STR);
    }
    $stmt->bindValue($paramIndex++, $perPage, PDO::PARAM_INT);
    $stmt->bindValue($paramIndex, $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    
    // Fetch results
    $menus = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $menus[] = [
            'id' => (int)$row['id'],
            'name' => $row['name'],
            'url' => $row['url'],
            'parent_id' => $row['parent_id'] ? (int)$row['parent_id'] : null,
            'parent_name' => isset($row['parent_name']) ? $row['parent_name'] : null,
            'sort_order' => (int)$row['sort_order'],
            'status' => $row['status'],
            'icon' => $row['icon'],
            'is_admin' => (bool)$row['is_admin'],
            'is_login_required' => (bool)$row['is_login_required'],
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at']
        ];
    }
    
    // Set response data
    $response['success'] = true;
    $response['data'] = $menus;
    $response['pagination'] = [
        'total_items' => $totalItems,
        'total_pages' => $totalPages,
        'current_page' => $page,
        'per_page' => $perPage,
        'has_next_page' => $page < $totalPages,
        'has_prev_page' => $page > 1,
        'start_item' => $totalItems > 0 ? $offset + 1 : 0,
        'end_item' => min($offset + $perPage, $totalItems)
    ];
    
} catch (PDOException $e) {
    // Database error
    $response['message'] = 'Database error: ' . $e->getMessage();
    http_response_code(500);
} catch (Exception $e) {
    // Other errors
    $response['message'] = 'Error: ' . $e->getMessage();
    http_response_code(500);
}

// Return JSON response
echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>
