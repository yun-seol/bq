<?php
require_once __DIR__ . '/admin/config/Database.php';
$pdo = Database::getInstance()->getConnection();

echo "Checking equipment_placement columns:\n";
try {
    $stmt = $pdo->query("DESCRIBE equipment_placement");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) { echo $e->getMessage() . "\n"; }

echo "Sample data:\n";
try {
    $stmt = $pdo->query("SELECT * FROM equipment_placement LIMIT 5");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) { echo $e->getMessage() . "\n"; }
