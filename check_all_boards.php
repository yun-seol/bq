<?php
require_once __DIR__ . '/admin/config/Database.php';
$pdo = Database::getInstance()->getConnection();

echo "Board Config:\n";
try {
    $stmt = $pdo->query("SELECT id, name, table_name FROM botanical_board_config");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) { echo $e->getMessage() . "\n"; }

echo "Menus:\n";
try {
    $stmt = $pdo->query("SELECT id, name, url FROM botanical_menus");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) { echo $e->getMessage() . "\n"; }
