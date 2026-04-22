<?php
require_once __DIR__ . '/../../../admin/config/cms_config.php';

header('Content-Type: application/json; charset=utf-8');

$pdo = getCMSConnection();
if (!$pdo) {
    echo json_encode(['success' => false, 'error' => 'DB connection failed']);
    exit;
}

$site_id = (int)($_GET['site_id'] ?? 0);

try {
    $stmt = $pdo->prepare("SELECT mn_id, mn_code, mn_parent, mn_name, mn_intro1, mn_url, mn_site, mn_rank, mn_level, mn_path, mn_target, mn_visible FROM " . CMS_TABLE_MENUS . " WHERE mn_site = ? ORDER BY mn_parent, mn_rank ASC");
    $stmt->execute([$site_id]);
    $menus = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['success' => true, 'menus' => $menus]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
