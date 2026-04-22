<?php
// Get page content for CMS (Admin)
require_once __DIR__ . '/../../../admin/config/cms_config.php';

header('Content-Type: application/json; charset=utf-8');

$pdo = getCMSConnection();
if (!$pdo) {
    echo json_encode(['success' => false, 'error' => 'DB connection failed']);
    exit;
}

$page_code = $_GET['page_code'] ?? '';
$page_site = (int)($_GET['page_site'] ?? 0);

if (empty($page_code)) {
    echo json_encode(['success' => false, 'error' => 'page_code required']);
    exit;
}

try {
    // Prefer exact site match; fall back to NULL (legacy) or 0 when requested site is 0
    $sql = "SELECT * FROM " . CMS_TABLE_PAGES . "
            WHERE page_code = ?
              AND (page_site = ? OR (page_site IS NULL AND ? = 0) OR (page_site = 0 AND ? = 0))
            ORDER BY CASE WHEN page_site = ? THEN 0 ELSE 1 END, page_date DESC
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$page_code, $page_site, $page_site, $page_site, $page_site]);
    $page = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($page) {
        echo json_encode([
            'success' => true,
            'page' => [
                'page_code' => $page['page_code'],
                'page_site' => (int)$page['page_site'],
                'page_html' => $page['page_html'],
                'page_content' => $page['page_content']
            ]
        ]);
    } else {
        echo json_encode(['success' => true, 'page' => null]);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
