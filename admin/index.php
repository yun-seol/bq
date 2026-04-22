<?php
/**
 * Botanical Garden Admin Panel
 * Main Entry Point
 */

// Start session
session_start();

// Define base path
$basePath = dirname(__DIR__);

// Load configuration (admin-local)
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/Database.php';
// Auth 파일 위치가 admin/config로 이전되었다면 아래 경로를 사용하세요.
// 기존 경로가 삭제되었다면, admin/config/Auth.php를 생성한 뒤 아래 require를 사용하십시오.
if (file_exists(__DIR__ . '/config/Auth.php')) {
    require_once __DIR__ . '/config/Auth.php';
} else if (file_exists($basePath . '/config/Auth.php')) {
    require_once $basePath . '/config/Auth.php';
}

// Initialize database connection
try {
    $db = Database::getInstance();
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Initialize authentication
$auth = new Auth($db);

// Set default timezone
date_default_timezone_set('Asia/Seoul');

// Define constants
define('ADMIN_PATH', __DIR__);
define('BASE_URL', 'http://' . $_SERVER['HTTP_HOST'] . '/admin');

// Check if user is logged in
$currentPage = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Legacy aliases to keep backward compatibility
$pageAliases = [
    'menu/create' => 'menu/write',
    'popup' => 'popup/list',
    'main-image' => 'main-image/list',
    'banner/main' => 'banner/list',
    'banner/side' => 'banner/list',
    'banner/popup' => 'banner/list',
    'statistics/daily' => 'statistics/list',
    'statistics/monthly' => 'statistics/list',
    'statistics/visitor' => 'statistics/list',
    'events' => 'event/list',
    'boards' => 'board/list',
    'popups' => 'popup/list',
];
if (isset($pageAliases[$currentPage])) {
    $currentPage = $pageAliases[$currentPage];
}

// Pages that don't require authentication
$publicPages = ['login', 'forgot-password', 'reset-password'];

// Redirect to login if not authenticated and not on a public page
if (!$auth->isLoggedIn() && !in_array($currentPage, $publicPages)) {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

// Get current user info if logged in
if ($auth->isLoggedIn()) {
    $currentUser = $auth->user();
}

// Resolve and include the requested page
// Try pages/<page>.php first, then pages/<page>/index.php
$pageFile = __DIR__ . '/pages/' . $currentPage . '.php';
$pageIndex = __DIR__ . '/pages/' . $currentPage . '/index.php';

if (file_exists($pageFile)) {
    include $pageFile;
} elseif (file_exists($pageIndex)) {
    include $pageIndex;
} else {
    // 404 - Page not found
    $notFound = __DIR__ . '/pages/404.php';
    if (file_exists($notFound)) {
        include $notFound;
    } else {
        // Minimal fallback 404 if file is missing
        http_response_code(404);
        echo '<!DOCTYPE html><html lang="ko"><head><meta charset="UTF-8"><title>404 Not Found</title></head><body style="font-family:sans-serif;padding:2rem"><h1>페이지를 찾을 수 없습니다.</h1><p>요청하신 페이지(<strong>' . htmlspecialchars($currentPage) . '</strong>)가 존재하지 않습니다.</p></body></html>';
    }
}

// Close database connection
$db = null;
?>
