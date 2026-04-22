<?php
require_once __DIR__ . '/admin/config/Database.php';
$pdo = Database::getInstance()->getConnection();

echo "Checking botanical_write_notice columns:\n";
try {
    $stmt = $pdo->query("DESCRIBE botanical_write_notice");
    print_r($stmt->fetchAll(PDO::FETCH_COLUMN));
} catch (Exception $e) { echo $e->getMessage() . "\n"; }

echo "Searching for 'fire' in table names:\n";
try {
    $stmt = $pdo->query("SHOW TABLES LIKE '%fire%'");
    print_r($stmt->fetchAll(PDO::FETCH_COLUMN));
} catch (Exception $e) { echo $e->getMessage() . "\n"; }

echo "Searching for 'safet' in table names:\n";
try {
    $stmt = $pdo->query("SHOW TABLES LIKE '%safet%'");
    print_r($stmt->fetchAll(PDO::FETCH_COLUMN));
} catch (Exception $e) { echo $e->getMessage() . "\n"; }

echo "Searching for 'extinguisher' in table names:\n";
try {
    $stmt = $pdo->query("SHOW TABLES LIKE '%extinguisher%'");
    print_r($stmt->fetchAll(PDO::FETCH_COLUMN));
} catch (Exception $e) { echo $e->getMessage() . "\n"; }
