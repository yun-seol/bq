<?php
require_once __DIR__ . '/admin/config/Database.php';
$pdo = Database::getInstance()->getConnection();

echo "Searching for schemas:\n";
try {
    $stmt = $pdo->query("SELECT schema_name FROM information_schema.schemata");
    print_r($stmt->fetchAll(PDO::FETCH_COLUMN));
} catch (Exception $e) { echo $e->getMessage() . "\n"; }

echo "Searching for table 'equipment_placement' in all schemas:\n";
try {
    $stmt = $pdo->query("SELECT TABLE_SCHEMA, TABLE_NAME FROM information_schema.tables WHERE TABLE_NAME LIKE '%equipment_placement%'");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) { echo $e->getMessage() . "\n"; }
