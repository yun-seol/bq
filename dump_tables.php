<?php
require_once __DIR__ . '/admin/config/Database.php';
try {
    $pdo = Database::getInstance()->getConnection();
    $st = $pdo->query('SHOW TABLES');
    file_put_contents('tables.txt', implode("\n", $st->fetchAll(PDO::FETCH_COLUMN)));
    echo "Done";
} catch (Exception $e) { echo $e->getMessage(); }
