<?php
require_once __DIR__ . '/admin/config/Database.php';
$pdo = Database::getInstance()->getConnection();

// Check board config
try {
    $stmt = $pdo->query("SELECT * FROM botanical_board_config");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (Exception $e) {
    echo "Error checking board_config: " . $e->getMessage() . "\n";
}

// Check if any board has relevant columns
// We don't know the table names yet, but usually they are `botanical_write_BOARDNAME`
