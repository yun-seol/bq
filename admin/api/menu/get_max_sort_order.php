<?php
/**
 * Menu API - Get Max Sort Order
 * Returns the maximum sort order for a given parent menu
 */

// Set headers
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Include database configuration
require_once __DIR__ . '/../../../config/database.php';
require_once __DIR__ . '/../../../config/Database.php';

// Initialize response array
$response = [
    'success' => false,
    'message' => '',
    'max_sort_order' => 0
];

try {
    // Get database connection
    $database = new Database();
    $db = $database->getConnection();
    
    // Get parent_id from request
    $parentId = isset($_GET['parent_id']) ? (int)$_GET['parent_id'] : null;
    
    // Prepare and execute query
    $query = "SELECT COALESCE(MAX(sort_order), 0) as max_sort FROM menus WHERE ";
    $params = [];
    
    if ($parentId) {
        $query .= "parent_id = ?";
        $params[] = $parentId;
    } else {
        $query .= "parent_id IS NULL";
    }
    
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $maxSortOrder = (int)$result['max_sort'];
    
    // Set response
    $response['success'] = true;
    $response['max_sort_order'] = $maxSortOrder;
    
} catch (PDOException $e) {
    // Database error
    $response['message'] = 'Database error: ' . $e->getMessage();
    http_response_code(500);
    error_log('Get max sort order error: ' . $e->getMessage());
} catch (Exception $e) {
    // Other errors
    $response['message'] = 'Error: ' . $e->getMessage();
    http_response_code(500);
    error_log('Error in get max sort order: ' . $e->getMessage());
}

// Return JSON response
echo json_encode($response, JSON_UNESCAPED_UNICODE);
?>
