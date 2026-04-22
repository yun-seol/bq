<?php
// Save page content for CMS (Admin)
require_once __DIR__ . '/../../../admin/config/cms_config.php';

header('Content-Type: application/json; charset=utf-8');

$pdo = getCMSConnection();
if (!$pdo) {
    echo json_encode(['success' => false, 'error' => 'DB connection failed']);
    exit;
}

$contentJson = $_POST['content'] ?? '';
$html = $_POST['html'] ?? '';
$page_code = $_POST['page_code'] ?? '';
$page_site = (int)($_POST['page_site'] ?? 0);
$user = $_SESSION['mb_id'] ?? 'admin';

if (empty($page_code)) {
    echo json_encode(['success' => false, 'error' => 'page_code required']);
    exit;
}

try {
    // Check existing
    $stmt = $pdo->prepare("SELECT * FROM " . CMS_TABLE_PAGES . " WHERE page_code = ? AND page_site = ? ORDER BY page_date DESC LIMIT 1");
    $stmt->execute([$page_code, $page_site]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing) {
        // Backup previous
        $backup = $pdo->prepare("INSERT INTO " . CMS_TABLE_PAGES_BACKUP . " (page_code, page_site, page_html, page_content, page_date, backup_reason) VALUES (?, ?, ?, ?, ?, 'admin_save')");
        $backup->execute([$page_code, $page_site, $existing['page_html'], $existing['page_content'] ?? '', $existing['page_date']]);

        // Update
        $update = $pdo->prepare("UPDATE " . CMS_TABLE_PAGES . " SET page_html = ?, page_content = ?, page_date = NOW(), updated_by = ? WHERE page_code = ? AND page_site = ?");
        $ok = $update->execute([$html, $contentJson, $user, $page_code, $page_site]);
    } else {
        // Insert new
        $insert = $pdo->prepare("INSERT INTO " . CMS_TABLE_PAGES . " (page_code, page_site, page_html, page_content, page_status, created_by, page_date) VALUES (?, ?, ?, ?, 'published', ?, NOW())");
        $ok = $insert->execute([$page_code, $page_site, $html, $contentJson, $user]);
    }

    echo json_encode(['success' => (bool)$ok]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
