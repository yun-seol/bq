<?php
/**
 * API Router
 * 
 * Routes API requests to the appropriate controller and method
 */

// Set error reporting
ini_set('display_errors', 0);
error_reporting(E_ALL);

// Set CORS headers (allow credentials, do not use * when sending cookies)
$origin = isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '';
if (!empty($origin)) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-API-KEY, Authorization');
    header('Access-Control-Max-Age: 3600');
} else {
    // Same-origin navigations generally don't need CORS, but keep methods/headers for OPTIONS probes
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-API-KEY, Authorization');
}

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Set content type to JSON
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);

// Load configuration and database
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/Database.php';

// Get the request URI and method
$requestUri = $_SERVER['REQUEST_URI'];
$requestMethod = $_SERVER['REQUEST_METHOD'];

// Check for method override
if (isset($_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'])) {
    $requestMethod = $_SERVER['HTTP_X_HTTP_METHOD_OVERRIDE'];
} elseif (isset($_GET['_method'])) {
    $requestMethod = $_GET['_method'];
} elseif ($requestMethod === 'POST' && isset($_POST['_method'])) {
    $requestMethod = $_POST['_method'];
}


// Remove query string from URI
$uri = parse_url($requestUri, PHP_URL_PATH);
$uri = str_replace('/admin/api', '', $uri);
$uri = trim($uri, '/');

// Split the URI into segments
$segments = $uri ? explode('/', $uri) : [];

// Default to home if no resource is specified
if (empty($segments[0])) {
    $segments = ['home'];
}

// Map URL segments to controller files
$resource = $segments[0];
$resource = $segments[0];
$id = $segments[1] ?? null;

// List of available API resources and their corresponding controller files
$apiResources = [
    'admins' => 'AdminController.php',
    'banners' => 'BannerController.php',
    'boards' => 'BoardController.php',
    'categories' => 'CategoryController.php',
    'events' => 'EventController.php',
    'menus' => 'MenuController.php',
    'pages' => 'PageController.php',
    'popups' => 'PopupController.php',
    'settings' => 'SettingController.php',
    'statistics' => 'StatisticController.php',
    'main-image' => 'MainImageController.php',
    'users' => 'UserController.php',
    'messages' => 'MessageController.php',
];

// Fallback: allow specifying resource via query string when rewrite is unavailable
if (!array_key_exists($resource, $apiResources)) {
    $fallback = isset($_GET['resource']) ? (string)$_GET['resource'] : (isset($_GET['r']) ? (string)$_GET['r'] : '');
    if ($fallback !== '' && array_key_exists($fallback, $apiResources)) {
        $resource = $fallback;
        if ($id === null && isset($_GET['id']) && is_numeric($_GET['id'])) {
            $id = (int)$_GET['id'];
        }
    }
}

// Check if the requested resource exists
if (!array_key_exists($resource, $apiResources)) {
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'message' => '요청하신 리소스를 찾을 수 없습니다.'
    ]);
    exit;
}

// Get the controller file path
$controllerFile = __DIR__ . '/' . $apiResources[$resource];

// Check if the controller file exists
if (!file_exists($controllerFile)) {
    http_response_code(501);
    echo json_encode([
        'success' => false,
        'message' => '요청하신 기능은 아직 구현되지 않았습니다.'
    ]);
    exit;
}

// Include the controller file
require_once $controllerFile;

// Extract the controller class name from the file name
$controllerName = str_replace('.php', '', $apiResources[$resource]);

// Check if the controller class exists
if (!class_exists($controllerName)) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => '내부 서버 오류가 발생했습니다.'
    ]);
    exit;
}

// Create a new instance of the controller
$controller = new $controllerName();

// Determine the method to call based on HTTP method and ID
$method = strtolower($requestMethod);

// For RESTful endpoints with ID
if ($id !== null && is_numeric($id)) {
    $method = $method . 'One';
    
    // Check if the method exists
    if (!method_exists($controller, $method)) {
        // Fall back to passing ID as parameter to the standard method
        $method = strtolower($requestMethod);
        $controller->$method($id);
        exit;
    }
    
    // Call the method with ID parameter
    $controller->$method($id);
    exit;
}

// For collection endpoints (without ID)
if (method_exists($controller, $method)) {
    $controller->$method();
    exit;
}

// If no matching method is found
http_response_code(405);
echo json_encode([
    'success' => false,
    'message' => '허용되지 않은 메소드입니다.'
]);

// Helper function to send JSON response
function sendJsonResponse($statusCode, $data) {
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}
