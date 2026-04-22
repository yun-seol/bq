<?php
require_once __DIR__ . '/admin/config/Database.php';
$pdo = Database::getInstance()->getConnection();

$stm = $pdo->query("SHOW TABLES");
$tables = $stm->fetchAll(PDO::FETCH_COLUMN);

foreach ($tables as $table) {
    try {
        $stm2 = $pdo->query("DESCRIBE `$table`");
        $cols = $stm2->fetchAll(PDO::FETCH_COLUMN);
        foreach ($cols as $col) {
            if (stripos($col, 'manufacture') !== false || stripos($col, 'expiry') !== false || stripos($col, 'date') !== false) {
                 // Also match 'date' just to see candidates, but maybe too many.
                 // Let's stick to manufacture/expiry first.
            }
        }
        // Actually, let's just print tables that have interesting columns.
        $found = false;
        foreach ($cols as $col) {
             if (stripos($col, 'manufacture') !== false || stripos($col, 'expiry') !== false) {
                 echo "Table: $table, Column: $col\n";
                 $found = true;
             }
        }
    } catch (Exception $e) {}
}
