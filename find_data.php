<?php
require_once __DIR__ . '/admin/config/Database.php';
$pdo = Database::getInstance()->getConnection();

$tables = [
    'botanical_notice_board',
    'botanical_announcement_board',
    'botanical_gardening_board',
    'botanical_board_posts'
];

foreach ($tables as $table) {
    echo "Checking $table...\n";
    try {
        // Search in title or content if they exist
        // First get columns
        $stmt = $pdo->query("DESCRIBE `$table`");
        $cols = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $where = [];
        foreach ($cols as $col) {
            if (in_array($col, ['title', 'subject', 'content', 'wr_subject', 'wr_content'])) {
                $where[] = "`$col` LIKE '%소화기%'";
            }
        }
        
        if (!empty($where)) {
            $sql = "SELECT * FROM `$table` WHERE " . implode(' OR ', $where) . " LIMIT 1";
            $stmt = $pdo->query($sql);
            if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                echo "Found in $table:\n";
                print_r($row);
                // Also print columns relative to dates
                echo "Columns in $table: " . implode(', ', $cols) . "\n";
            }
        }
    } catch (Exception $e) { echo $e->getMessage() . "\n"; }
}
