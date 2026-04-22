<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';

@set_time_limit(0);
@ini_set('max_execution_time', '0');

header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

try {
  $pdo->exec("CREATE TABLE IF NOT EXISTS `group_reservations` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `reserved_date` DATE NOT NULL,
    `name` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(50) NOT NULL,
    `group_name` VARCHAR(255) NULL,
    `people_count` INT NOT NULL DEFAULT 1,
    `memo` TEXT NULL,
    `status` ENUM('pending','confirmed','cancelled') NOT NULL DEFAULT 'pending',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    INDEX (`reserved_date`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

  // Settings per year: use_holidays flag, temporary/exclude lists
  $pdo->exec("CREATE TABLE IF NOT EXISTS `group_reservation_holiday_settings` (
    `year` INT NOT NULL,
    `use_holidays` TINYINT(1) NOT NULL DEFAULT 1,
    `weekly` JSON NULL,
    `temporary` JSON NULL,
    `exclude` JSON NULL,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`year`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

  // Ensure columns exist for settings table
  try {
    $colsSet = $pdo->query("SHOW COLUMNS FROM `group_reservation_holiday_settings`")->fetchAll(PDO::FETCH_ASSOC);
    $mapSet = [];
    foreach ($colsSet as $c) { $mapSet[$c['Field']] = $c; }
    if (!isset($mapSet['weekly'])) { $pdo->exec("ALTER TABLE `group_reservation_holiday_settings` ADD COLUMN `weekly` JSON NULL AFTER `use_holidays`"); }
    if (!isset($mapSet['temporary'])) { $pdo->exec("ALTER TABLE `group_reservation_holiday_settings` ADD COLUMN `temporary` JSON NULL AFTER `weekly`"); }
    if (!isset($mapSet['exclude'])) { $pdo->exec("ALTER TABLE `group_reservation_holiday_settings` ADD COLUMN `exclude` JSON NULL AFTER `temporary`"); }
  } catch (Throwable $e) { /* ignore */ }

  // Public holidays per year (KR)
  $pdo->exec("CREATE TABLE IF NOT EXISTS `group_reservation_public_holidays` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `year` INT NOT NULL,
    `holiday_date` DATE NOT NULL,
    `name` VARCHAR(255) NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_public_year_date` (`year`, `holiday_date`),
    INDEX (`year`),
    INDEX (`holiday_date`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

  $pdo->exec("CREATE TABLE IF NOT EXISTS `group_reservation_holidays` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `holiday_date` DATE NOT NULL,
    `title` VARCHAR(255) NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_holiday` (`holiday_date`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

  // Weekly closed days (0=Sunday .. 6=Saturday)
  $pdo->exec("CREATE TABLE IF NOT EXISTS `group_reservation_weekly_closed` (
    `weekday` TINYINT(1) NOT NULL,
    `is_closed` TINYINT(1) NOT NULL DEFAULT 0,
    PRIMARY KEY (`weekday`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

  // Per-day, per-slot capacities (timeslots)
  $pdo->exec("CREATE TABLE IF NOT EXISTS `group_reservation_timeslots` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `reserved_date` DATE NOT NULL,
    `slot_code` VARCHAR(20) NOT NULL,
    `capacity` INT NOT NULL DEFAULT 0,
    `reserved_count` INT NOT NULL DEFAULT 0,
    `note` VARCHAR(255) NULL,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_date_slot` (`reserved_date`,`slot_code`),
    INDEX (`reserved_date`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

  // Pricing table (single row)
  $pdo->exec("CREATE TABLE IF NOT EXISTS `group_reservation_pricing` (
    `id` TINYINT(1) NOT NULL DEFAULT 1,
    `price_child` INT NOT NULL DEFAULT 1000,
    `price_teen` INT NOT NULL DEFAULT 1500,
    `price_adult` INT NOT NULL DEFAULT 2000,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
  // Ensure single row exists
  $pdo->exec("INSERT IGNORE INTO `group_reservation_pricing` (id) VALUES (1);");

  // Base pricing categories (dynamic basic fees)
  $pdo->exec("CREATE TABLE IF NOT EXISTS `group_reservation_pricing_base` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(50) NULL,
    `label` VARCHAR(100) NOT NULL,
    `amount` INT NOT NULL DEFAULT 0,
    `sort_order` INT NOT NULL DEFAULT 0,
    `active` TINYINT(1) NOT NULL DEFAULT 1,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_code` (`code`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
  // Migrate legacy pricing into base when base is empty
  try {
    $cntBase = (int)$pdo->query('SELECT COUNT(*) FROM group_reservation_pricing_base')->fetchColumn();
    if ($cntBase === 0) {
      $legacy = $pdo->query('SELECT price_child, price_teen, price_adult FROM group_reservation_pricing WHERE id=1')->fetch(PDO::FETCH_ASSOC) ?: ['price_child'=>1000,'price_teen'=>1500,'price_adult'=>2000];
      $insB = $pdo->prepare('INSERT INTO group_reservation_pricing_base (code,label,amount,sort_order,active) VALUES (?,?,?,?,1)');
      $insB->execute(['child','어린이',(int)$legacy['price_child'],0]);
      $insB->execute(['teen','청소년·군인',(int)$legacy['price_teen'],1]);
      $insB->execute(['adult','일반',(int)$legacy['price_adult'],2]);
    }
  } catch (Throwable $e) { /* ignore */ }

  // Additional pricing items (CRUD)
  $pdo->exec("CREATE TABLE IF NOT EXISTS `group_reservation_pricing_items` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `label` VARCHAR(100) NOT NULL,
    `amount` INT NOT NULL DEFAULT 0,
    `sort_order` INT NOT NULL DEFAULT 0,
    `active` TINYINT(1) NOT NULL DEFAULT 1,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

  // Extend reservations with timeslot and counts/contacts/amount (best-effort)
  $cols = $pdo->query("SHOW COLUMNS FROM `group_reservations`")->fetchAll(PDO::FETCH_COLUMN, 0);
  $addCol = function($name,$ddl) use($cols,$pdo){ if (!in_array($name, $cols, true)) { $pdo->exec("ALTER TABLE `group_reservations` ADD COLUMN $ddl"); } };
  $addCol('slot_code', "`slot_code` ENUM('09-11','11-13','13-15','15-17') NULL AFTER `reserved_date`");
  $addCol('child_count', "`child_count` INT NOT NULL DEFAULT 0 AFTER `people_count`");
  $addCol('teen_count', "`teen_count` INT NOT NULL DEFAULT 0 AFTER `child_count`");
  $addCol('adult_count', "`adult_count` INT NOT NULL DEFAULT 0 AFTER `teen_count`");
  $addCol('free_count', "`free_count` INT NOT NULL DEFAULT 0 AFTER `adult_count`");
  $addCol('pricing_breakdown', "`pricing_breakdown` LONGTEXT NULL AFTER `free_count`");
  $addCol('email', "`email` VARCHAR(150) NULL AFTER `phone`");
  $addCol('tel', "`tel` VARCHAR(50) NULL AFTER `email`");
  $addCol('mobile', "`mobile` VARCHAR(50) NULL AFTER `tel`");
  $addCol('total_amount', "`total_amount` INT NOT NULL DEFAULT 0 AFTER `memo`");
  $addCol('attachment_path', "`attachment_path` VARCHAR(255) NULL AFTER `mobile`");

  // Helpful indices
  try { $pdo->exec("CREATE INDEX IF NOT EXISTS idx_reservations_slot ON `group_reservations` (`slot_code`)"); } catch (Throwable $e) {}
  try { $pdo->exec("CREATE INDEX IF NOT EXISTS idx_reservations_status ON `group_reservations` (`status`)"); } catch (Throwable $e) {}

  // Migrate existing schema for dynamic slots
  try {
    $colsTs = $pdo->query("SHOW COLUMNS FROM `group_reservation_timeslots`")->fetchAll(PDO::FETCH_ASSOC);
    $colMap = [];
    foreach ($colsTs as $c) { $colMap[$c['Field']] = $c; }
    // Ensure slot_code is VARCHAR(20)
    if (isset($colMap['slot_code']) && stripos($colMap['slot_code']['Type'], 'enum(') === 0) {
      $pdo->exec("ALTER TABLE `group_reservation_timeslots` MODIFY COLUMN `slot_code` VARCHAR(20) NOT NULL");
    }
    // Add start_time, end_time, slot_label
    if (!isset($colMap['start_time'])) { $pdo->exec("ALTER TABLE `group_reservation_timeslots` ADD COLUMN `start_time` TIME NULL AFTER `slot_code`"); }
    if (!isset($colMap['end_time'])) { $pdo->exec("ALTER TABLE `group_reservation_timeslots` ADD COLUMN `end_time` TIME NULL AFTER `start_time`"); }
    if (!isset($colMap['slot_label'])) { $pdo->exec("ALTER TABLE `group_reservation_timeslots` ADD COLUMN `slot_label` VARCHAR(50) NULL AFTER `end_time`"); }

    // Ensure unique key (reserved_date, slot_code) for legacy DBs and dedupe existing rows
    try {
      $idx = $pdo->query("SHOW INDEX FROM `group_reservation_timeslots` WHERE Key_name='uniq_date_slot'")->fetch(PDO::FETCH_ASSOC);
      if (!$idx) {
        // Prefer rows having start_time (new schema). Remove null-time duplicates first.
        try {
          $pdo->exec("DELETE t1 FROM group_reservation_timeslots t1\n            WHERE t1.start_time IS NULL\n              AND EXISTS (\n                SELECT 1 FROM group_reservation_timeslots t2\n                WHERE t2.reserved_date = t1.reserved_date\n                  AND t2.slot_code = t1.slot_code\n                  AND t2.start_time IS NOT NULL\n              )");
        } catch (Throwable $e) { /* ignore */ }
        // Remove remaining duplicates keeping the smallest id
        try {
          $pdo->exec("DELETE t1 FROM group_reservation_timeslots t1\n            JOIN group_reservation_timeslots t2\n              ON t1.reserved_date = t2.reserved_date\n             AND t1.slot_code = t2.slot_code\n             AND t1.id > t2.id");
        } catch (Throwable $e) { /* ignore */ }
        // Add unique key
        try {
          $pdo->exec("ALTER TABLE `group_reservation_timeslots` ADD UNIQUE KEY `uniq_date_slot` (`reserved_date`,`slot_code`)");
        } catch (Throwable $e) { /* ignore */ }
      }
    } catch (Throwable $e) { /* ignore */ }
  } catch (Throwable $e) { /* ignore */ }

  // Audit log table for changes
  $pdo->exec("CREATE TABLE IF NOT EXISTS `group_reservation_audit_log` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `action` VARCHAR(50) NOT NULL,
    `entity` VARCHAR(50) NULL,
    `entity_id` VARCHAR(100) NULL,
    `details` JSON NULL,
    `actor_ip` VARCHAR(45) NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX (`action`),
    INDEX (`entity`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

  // Migrate reservations.slot_code to VARCHAR if it's ENUM
  try {
    $colsRes = $pdo->query("SHOW COLUMNS FROM `group_reservations`")->fetchAll(PDO::FETCH_ASSOC);
    $mapRes = [];
    foreach ($colsRes as $c) { $mapRes[$c['Field']] = $c; }
    if (isset($mapRes['slot_code']) && stripos($mapRes['slot_code']['Type'], 'enum(') === 0) {
      $pdo->exec("ALTER TABLE `group_reservations` MODIFY COLUMN `slot_code` VARCHAR(20) NULL");
    }
  } catch (Throwable $e) { /* ignore */ }

  // Ensure `group_reservations`.`id` is AUTO_INCREMENT and PRIMARY KEY (fix legacy schemas)
  try {
    $idCol = $pdo->query("SHOW COLUMNS FROM `group_reservations` LIKE 'id'")->fetch(PDO::FETCH_ASSOC);
    if ($idCol && stripos((string)($idCol['Extra'] ?? ''), 'auto_increment') === false) {
      $pdo->exec("ALTER TABLE `group_reservations` MODIFY COLUMN `id` INT NOT NULL AUTO_INCREMENT");
    }
    $hasPk = $pdo->query("SHOW INDEX FROM `group_reservations` WHERE Key_name='PRIMARY'")->fetch(PDO::FETCH_ASSOC);
    if (!$hasPk) {
      $pdo->exec("ALTER TABLE `group_reservations` ADD PRIMARY KEY (`id`)");
    }
    // Re-check; if still missing, perform safe fallback using a surrogate column
    $idCol2 = $pdo->query("SHOW COLUMNS FROM `group_reservations` LIKE 'id'")->fetch(PDO::FETCH_ASSOC);
    $hasPk2 = $pdo->query("SHOW INDEX FROM `group_reservations` WHERE Key_name='PRIMARY'")->fetch(PDO::FETCH_ASSOC);
    $needsFix = !$idCol2 || stripos((string)($idCol2['Extra'] ?? ''), 'auto_increment') === false || !$hasPk2;
    if ($needsFix) {
      // 1) create id2 as auto-increment primary key if not exists
      $existsId2 = $pdo->query("SHOW COLUMNS FROM `group_reservations` LIKE 'id2'")->fetch(PDO::FETCH_ASSOC);
      if (!$existsId2) {
        $pdo->exec("ALTER TABLE `group_reservations` ADD COLUMN `id2` INT NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST");
      } else {
        // Ensure id2 is auto-increment + primary key
        $pdo->exec("ALTER TABLE `group_reservations` MODIFY COLUMN `id2` INT NOT NULL AUTO_INCREMENT");
        $hasPkNow = $pdo->query("SHOW INDEX FROM `group_reservations` WHERE Key_name='PRIMARY'")->fetch(PDO::FETCH_ASSOC);
        if (!$hasPkNow) { $pdo->exec("ALTER TABLE `group_reservations` ADD PRIMARY KEY (`id2`)"); }
      }
      // 2) drop old id column if exists
      $idExistsNow = $pdo->query("SHOW COLUMNS FROM `group_reservations` LIKE 'id'")->fetch(PDO::FETCH_ASSOC);
      if ($idExistsNow) { $pdo->exec("ALTER TABLE `group_reservations` DROP COLUMN `id`"); }
      // 3) rename id2 -> id (keep auto-increment primary key)
      $pdo->exec("ALTER TABLE `group_reservations` CHANGE COLUMN `id2` `id` INT NOT NULL AUTO_INCREMENT");
    }
  } catch (Throwable $e) { /* ignore */ }

  echo json_encode(['success'=>true]);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
