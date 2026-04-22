<?php
require_once __DIR__ . '/../../config/Database.php';
header('Content-Type: application/json');

$id = 2; // Target ID

try {
    $pdo = Database::getInstance()->getConnection();
    $stmt = $pdo->prepare("DELETE FROM plant_photos WHERE plant_id = ?");
    $stmt->execute([$id]);
    $count = $stmt->rowCount();
    echo json_encode(['success' => true, 'deleted_count' => $count]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
