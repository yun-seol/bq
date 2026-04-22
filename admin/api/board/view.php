<?php
// Admin Board View API (generic)
require_once __DIR__ . '/../../../config/Database.php';

header('Content-Type: application/json; charset=utf-8');

try { $db = Database::getInstance(); $pdo = $db->getConnection(); } catch (Exception $e) { echo json_encode(['error'=>'DB connection failed']); exit; }

$table = isset($_GET['table']) ? trim($_GET['table']) : '';
$pk = isset($_GET['pk']) ? trim($_GET['pk']) : 'wr_id';
$id = isset($_GET['id']) ? $_GET['id'] : null;

if ($table === '' || $id === null) { echo json_encode(['error'=>'table and id required']); exit; }

try {
    $sql = "SELECT * FROM `" . str_replace(['`','"'], '', $table) . "` WHERE `" . str_replace(['`','"'], '', $pk) . "` = ? LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) { echo json_encode(['success'=>false,'error'=>'not found']); exit; }
    echo json_encode(['success'=>true,'data'=>$row], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
