<?php
// Ensure DB schema for Education Programs and Applications
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';

header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

try {
  // Programs table
  $pdo->exec("CREATE TABLE IF NOT EXISTS `edu_programs` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(255) NOT NULL,
    `target` VARCHAR(255) NULL,
    `apply_start` DATETIME NULL,
    `apply_end` DATETIME NULL,
    `place` VARCHAR(255) NULL,
    `fee` VARCHAR(255) NULL,
    `capacity` INT NULL,
    `run_start` DATETIME NULL,
    `run_end` DATETIME NULL,
    `apply_method` ENUM('homepage_firstcome','homepage_lottery') NULL,
    `cancel_until` DATETIME NULL,
    `contact_phone` VARCHAR(64) NULL,
    `selection_method` VARCHAR(255) NULL,
    `summary` TEXT NULL,
    `materials` TEXT NULL,
    `description` MEDIUMTEXT NULL,
    `image_url` VARCHAR(512) NULL,
    `thumbnail_url` VARCHAR(512) NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

  // Applications table
  $pdo->exec("CREATE TABLE IF NOT EXISTS `edu_applications` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `program_id` INT NOT NULL,
    `apply_date` DATE NULL,
    `round_no` INT NULL,
    `name` VARCHAR(100) NOT NULL,
    `phone` VARCHAR(50) NOT NULL,
    `people_count` INT NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX (`program_id`),
    CONSTRAINT `fk_edu_app_program` FOREIGN KEY (`program_id`) REFERENCES `edu_programs`(`id`) ON DELETE CASCADE
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

  // Helper: add column if not exists (for MySQL)
  $addColumn = function(string $table, string $column, string $definition) use ($pdo) {
    $q = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $q->execute([$table, $column]);
    if ((int)$q->fetchColumn() === 0) {
      $pdo->exec("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
    }
  };

  // Rounds table
  $pdo->exec("CREATE TABLE IF NOT EXISTS `edu_program_rounds` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `program_id` INT NOT NULL,
    `round_date` DATE NULL,
    `round_start` TIME NULL,
    `round_end` TIME NULL,
    `capacity` INT NULL,
    `price` INT NULL,
    `status` ENUM('open','closed','cancelled') NULL DEFAULT 'open',
    `notes` VARCHAR(255) NULL,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY(`id`),
    INDEX(`program_id`),
    CONSTRAINT `fk_edu_round_program` FOREIGN KEY (`program_id`) REFERENCES `edu_programs`(`id`) ON DELETE CASCADE
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

  // Applications: add round_id and FK to rounds (optional)
  $addColumn('edu_applications', 'round_id', 'INT NULL AFTER `round_no`');
  try { $pdo->exec("ALTER TABLE `edu_applications` ADD CONSTRAINT `fk_edu_app_round` FOREIGN KEY (`round_id`) REFERENCES `edu_program_rounds`(`id`) ON DELETE SET NULL"); } catch (Throwable $e) { /* may already exist */ }

  echo json_encode(['success'=>true]);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}

