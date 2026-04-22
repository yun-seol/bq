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
            if (stripos($col, 'expiry') !== false || stripos($col, 'manufacture') !== false) {
                 echo "MATCH FOUND: Table $table, Column $col\n";
            }
             // Also print all date columns to see if there is something like "mfg_date"
            if (stripos($col, 'date') !== false && !in_array($col, ['created_at', 'updated_at', 'deleted_at', 'reg_date', 'date'])) {
                 echo "Potential Date Column: Table $table, Column $col\n";
            }
        }
    } catch (Exception $e) {}
}
