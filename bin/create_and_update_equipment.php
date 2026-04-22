<?php
require_once __DIR__ . '/../admin/config/Database.php';
require_once __DIR__ . '/../admin/config/config.php';

$pdo = Database::getInstance()->getConnection();

// 1. Create Table
$sqlCreate = "CREATE TABLE IF NOT EXISTS `equipment_placement` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` varchar(50) DEFAULT NULL COMMENT '장비 유형',
  `manufacture_date` date DEFAULT NULL COMMENT '제조일자',
  `expiry_date` date DEFAULT NULL COMMENT '사용기한',
  `location` varchar(255) DEFAULT NULL COMMENT '배치 장소',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

try {
    $pdo->exec($sqlCreate);
    echo "Table 'equipment_placement' created (or already exists).\n";
} catch (Exception $e) {
    die("Error creating table: " . $e->getMessage() . "\n");
}

// 2. Insert Test Data (only if empty, to verify logic)
$stm = $pdo->query("SELECT COUNT(*) FROM equipment_placement");
if ($stm->fetchColumn() == 0) {
    // Insert the user's example: 2021-05-01
    $pdo->exec("INSERT INTO equipment_placement (type, manufacture_date, location) VALUES ('소화기', '2021-05-01', '테스트 위치')");
    echo "Inserted test record for 2021-05-01.\n";
}

// 3. Update Logic
// manufacture_date 2021-05-01 -> expiry_date 2031-04-30 (10 years - 1 day)
$sqlUpdate = "UPDATE `equipment_placement`
SET `expiry_date` = DATE_SUB(DATE_ADD(`manufacture_date`, INTERVAL 10 YEAR), INTERVAL 1 DAY)
WHERE `manufacture_date` IS NOT NULL 
  AND `manufacture_date` > '1000-01-01'"; // Safer check than != '0000-00-00' in strict mode

try {
    $stmt = $pdo->prepare($sqlUpdate);
    $stmt->execute();
    $count = $stmt->rowCount();
    echo "Updated $count rows.\n";
} catch (Exception $e) {
    die("Error updating rows: " . $e->getMessage() . "\n");
}

// 4. Verification output
$stmt = $pdo->query("SELECT * FROM equipment_placement");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
print_r($rows);
