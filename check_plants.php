<?php
require_once __DIR__ . '/admin/config/Database.php';
$pdo = Database::getInstance()->getConnection();

echo "Checking botanical_plants columns:\n";
try {
    $stmt = $pdo->query("DESCRIBE botanical_plants");
    print_r($stmt->fetchAll(PDO::FETCH_COLUMN));
} catch (Exception $e) { echo $e->getMessage() . "\n"; }

echo "Checking plants columns:\n";
try {
    $stmt = $pdo->query("DESCRIBE plants");
    print_r($stmt->fetchAll(PDO::FETCH_COLUMN));
} catch (Exception $e) { echo $e->getMessage() . "\n"; }

echo "Searching for '10년' in botanical_announcement_board:\n";
try {
    $stmt = $pdo->query("SELECT * FROM botanical_announcement_board WHERE content LIKE '%10년%'");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) { echo $e->getMessage() . "\n"; }
