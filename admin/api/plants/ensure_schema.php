<?php
// Ensure DB schema for Plants Encyclopedia
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';

header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

try {
  // Plants master table
  $pdo->exec("CREATE TABLE IF NOT EXISTS `plants` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `korean_name` VARCHAR(255) NOT NULL,          -- 식물명
    `scientific_name` VARCHAR(255) NULL,          -- 학명
    `english_name` VARCHAR(255) NULL,             -- 영문명
    `usage` VARCHAR(255) NULL,                    -- 용도
    `flower_language` VARCHAR(255) NULL,          -- 꽃말
    `origin` VARCHAR(255) NULL,                   -- 원산지
    `distribution_area` VARCHAR(255) NULL,        -- 분포면적
    `feature` TEXT NULL,                          -- 식물특징
    `culture_note` TEXT NULL,                     -- 문화/예술에서 언급
    `places_note` TEXT NULL,                      -- 주변에서 볼 수 있는 장소(텍스트)
    `places_geojson` MEDIUMTEXT NULL,             -- 지도 연동용(GeoJSON/좌표 리스트)
    `thumb_url` VARCHAR(512) NULL,                -- 썸네일 1장
    `tags_json` MEDIUMTEXT NULL,                  -- 해시태그 JSON 배열 (최대 20개)
    `views` INT NOT NULL DEFAULT 0,               -- 조회수
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (`id`)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

  // 기존 테이블에 tags_json 컬럼이 없다면 추가
  try {
    $pdo->query("SELECT `tags_json` FROM `plants` LIMIT 1");
  } catch (Throwable $ie) {
    $pdo->exec("ALTER TABLE `plants` ADD COLUMN `tags_json` MEDIUMTEXT NULL AFTER `thumb_url`");
  }

  // Plants photos table (max 10 by UI, 제약은 애플리케이션에서 관리)
  $pdo->exec("CREATE TABLE IF NOT EXISTS `plant_photos` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `plant_id` INT NOT NULL,
    `file_url` VARCHAR(512) NOT NULL,
    `original_name` VARCHAR(255) NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX (`plant_id`),
    CONSTRAINT `fk_photo_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants`(`id`) ON DELETE CASCADE
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

  $pdo->exec("CREATE TABLE IF NOT EXISTS `plant_tags` (
    `id` INT NOT NULL AUTO_INCREMENT,
    `plant_id` INT NOT NULL,
    `tag` VARCHAR(100) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_plant_tag` (`plant_id`,`tag`),
    INDEX (`tag`),
    CONSTRAINT `fk_tag_plant` FOREIGN KEY (`plant_id`) REFERENCES `plants`(`id`) ON DELETE CASCADE
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

  echo json_encode(['success'=>true]);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
