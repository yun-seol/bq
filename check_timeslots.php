<?php
require_once __DIR__ . '/admin/config/Database.php';
$pdo = Database::getInstance()->getConnection();
$stmt = $pdo->query("SELECT * FROM group_reservation_timeslots ORDER BY reserved_date DESC LIMIT 5");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
