<?php
require_once __DIR__ . '/admin/config/Database.php';
$pdo = Database::getInstance()->getConnection();

echo "Searching for tables like '%equipment%':\n";
try {
    $stmt = $pdo->query("SHOW TABLES LIKE '%equipment%'");
    print_r($stmt->fetchAll(PDO::FETCH_COLUMN));
} catch (Exception $e) { echo $e->getMessage() . "\n"; }

echo "Searching for tables like '%placement%':\n";
try {
    $stmt = $pdo->query("SHOW TABLES LIKE '%placement%'");
    print_r($stmt->fetchAll(PDO::FETCH_COLUMN));
} catch (Exception $e) { echo $e->getMessage() . "\n"; }

echo "Searching for tables like '%fire%':\n"; // Just in case
try {
    $stmt = $pdo->query("SHOW TABLES LIKE '%fire%'");
    print_r($stmt->fetchAll(PDO::FETCH_COLUMN));
} catch (Exception $e) { echo $e->getMessage() . "\n"; }
