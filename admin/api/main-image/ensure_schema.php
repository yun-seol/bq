<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');
try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

function column_exists(PDO $pdo, string $table, string $column): bool {
  $quoted = $pdo->quote($column);
  $stmt = $pdo->query("SHOW COLUMNS FROM `{$table}` LIKE {$quoted}");
  return $stmt && $stmt->fetch() !== false;
}

try {
  $table = DB_PREFIX . 'main_images';
  $pdo->exec("CREATE TABLE IF NOT EXISTS `{$table}` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(255) NULL,
    `position` VARCHAR(50) NOT NULL DEFAULT 'main',
    `main_title` VARCHAR(255) NULL,
    `sub_title` VARCHAR(255) NULL,
    `description` TEXT NULL,
    `media_type` ENUM('image','video') NOT NULL DEFAULT 'image',
    `image_url` VARCHAR(512) NULL,
    `video_url` VARCHAR(512) NULL,
    `link_url` VARCHAR(512) NULL,
    `menu_id` INT NULL,
    `menu_path` VARCHAR(255) NULL,
    `sub_code` VARCHAR(20) NULL,
    `target` VARCHAR(20) NOT NULL DEFAULT '_self',
    `start_date` DATETIME NULL,
    `end_date` DATETIME NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_by` INT NULL,
    `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    INDEX (`is_active`), INDEX(`sort_order`), INDEX(`start_date`), INDEX(`end_date`), INDEX(`menu_id`), INDEX(`menu_path`), INDEX(`position`), INDEX(`sub_code`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

  $columns = [
    'position' => "ADD COLUMN `position` VARCHAR(50) NOT NULL DEFAULT 'main'",
    'main_title' => "ADD COLUMN `main_title` VARCHAR(255) NULL",
    'sub_title' => "ADD COLUMN `sub_title` VARCHAR(255) NULL",
    'description' => "ADD COLUMN `description` TEXT NULL",
    'media_type' => "ADD COLUMN `media_type` ENUM('image','video') NOT NULL DEFAULT 'image'",
    'image_url' => "ADD COLUMN `image_url` VARCHAR(512) NULL",
    'video_url' => "ADD COLUMN `video_url` VARCHAR(512) NULL",
    'link_url' => "ADD COLUMN `link_url` VARCHAR(512) NULL",
    'menu_id' => "ADD COLUMN `menu_id` INT NULL",
    'menu_path' => "ADD COLUMN `menu_path` VARCHAR(255) NULL",
    'sub_code' => "ADD COLUMN `sub_code` VARCHAR(20) NULL",
    'target' => "ADD COLUMN `target` VARCHAR(20) NOT NULL DEFAULT '_self'",
  ];

  foreach ($columns as $name => $ddl) {
    if (column_exists($pdo, $table, $name)) {
      continue;
    }
    $pdo->exec("ALTER TABLE `{$table}` {$ddl}");
  }

  echo json_encode(['success'=>true]);
} catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>$e->getMessage()]); }
