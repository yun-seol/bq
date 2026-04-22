<?php
require_once __DIR__ . '/admin/config/Database.php';
$pdo = Database::getInstance()->getConnection();

$tables = ['botanical_notice_board', 'botanical_announcement_board', 'botanical_pages'];

foreach ($tables as $table) {
    echo "Titles in $table:\n";
    try {
        $col = ($table === 'botanical_pages') ? 'title' : 'subject'; // Boards usually use subject
        if ($table === 'botanical_pages') $col = 'title'; // Pages use title
        
        // Double check column name
        $cols = $pdo->query("DESCRIBE `$table`")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array($col, $cols)) $col = 'title'; // Fallback
        
        $stmt = $pdo->query("SELECT id, `$col` FROM `$table` LIMIT 20");
        print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
    } catch (Exception $e) { echo $e->getMessage() . "\n"; }
}
