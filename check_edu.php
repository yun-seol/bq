<?php
require_once __DIR__ . '/admin/config/Database.php';
$pdo = Database::getInstance()->getConnection();

echo "Checking edu_programs columns:\n";
try {
    $stmt = $pdo->query("DESCRIBE edu_programs");
    print_r($stmt->fetchAll(PDO::FETCH_COLUMN));
} catch (Exception $e) { echo $e->getMessage() . "\n"; }

echo "Searching for 'expiry_date' in botanical_board_posts content:\n";
try {
    $stmt = $pdo->query("SELECT * FROM botanical_board_posts WHERE content LIKE '%expiry_date%' OR extra_fields LIKE '%expiry_date%' LIMIT 1");
    print_r($stmt->fetch(PDO::FETCH_ASSOC));
} catch (Exception $e) { echo $e->getMessage() . "\n"; }
