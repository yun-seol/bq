<?php
require_once __DIR__ . '/../admin/config/Database.php';
require_once __DIR__ . '/../admin/config/config.php';

$pdo = Database::getInstance()->getConnection();

// Try to find the table name
$tables = ['equipment_placement', 'botanical_equipment_placement'];
$targetTable = null;

 foreach ($tables as $t) {
    try {
        $result = $pdo->query("SELECT 1 FROM `$t` LIMIT 1");
        $targetTable = $t;
        break;
    } catch (Exception $e) {
        continue;
    }
}

if (!$targetTable) {
    echo "Error: Table 'equipment_placement' (or 'botanical_equipment_placement') not found in database.\n";
    // Check if we should create it? For now just exit.
    exit(1);
}

echo "Found table: $targetTable\n";

// Update logic: expiry_date = manufacture_date + 10 years - 1 day
// User example: 2021-05-01 -> 2031-04-30

$sql = "UPDATE `$targetTable` 
        SET expiry_date = DATE_SUB(DATE_ADD(manufacture_date, INTERVAL 10 YEAR), INTERVAL 1 DAY)
        WHERE manufacture_date IS NOT NULL AND manufacture_date != '0000-00-00'";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $count = $stmt->rowCount();
    echo "Successfully updated $count rows in '$targetTable'.\n";
    
    // Check a sample
    $stmt = $pdo->query("SELECT manufacture_date, expiry_date FROM `$targetTable` LIMIT 5");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    print_r($rows);
    
} catch (Exception $e) {
    echo "Update failed: " . $e->getMessage() . "\n";
}
