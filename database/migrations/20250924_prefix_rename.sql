-- Migration: Rename cms_* tables to botanical_* and move boards_config to botanical_board_config
-- Generated at 2025-09-24

-- Use the current database
SET @db := DATABASE();

-- Helper: function-like macro via variables and prepared statements
-- RENAME or COPY cms_block_menus -> botanical_menus
SET @src := 'cms_block_menus';
SET @dst := 'botanical_menus';
SELECT COUNT(*) INTO @src_exists FROM information_schema.tables WHERE table_schema=@db AND table_name=@src;
SELECT COUNT(*) INTO @dst_exists FROM information_schema.tables WHERE table_schema=@db AND table_name=@dst;
SET @sql := NULL;
IF @src_exists = 1 AND @dst_exists = 0 THEN
  SET @sql := CONCAT('RENAME TABLE `', @src, '` TO `', @dst, '`');
ELSEIF @src_exists = 1 AND @dst_exists = 1 THEN
  SET @sql := CONCAT('INSERT IGNORE INTO `', @dst, '` SELECT * FROM `', @src, '`');
END IF;
IF @sql IS NOT NULL THEN PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt; END IF;

-- RENAME or COPY cms_block_pages -> botanical_pages
SET @src := 'cms_block_pages';
SET @dst := 'botanical_pages';
SELECT COUNT(*) INTO @src_exists FROM information_schema.tables WHERE table_schema=@db AND table_name=@src;
SELECT COUNT(*) INTO @dst_exists FROM information_schema.tables WHERE table_schema=@db AND table_name=@dst;
SET @sql := NULL;
IF @src_exists = 1 AND @dst_exists = 0 THEN
  SET @sql := CONCAT('RENAME TABLE `', @src, '` TO `', @dst, '`');
ELSEIF @src_exists = 1 AND @dst_exists = 1 THEN
  SET @sql := CONCAT('INSERT IGNORE INTO `', @dst, '` SELECT * FROM `', @src, '`');
END IF;
IF @sql IS NOT NULL THEN PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt; END IF;

-- RENAME or COPY cms_block_pages_backup -> botanical_pages_backup
SET @src := 'cms_block_pages_backup';
SET @dst := 'botanical_pages_backup';
SELECT COUNT(*) INTO @src_exists FROM information_schema.tables WHERE table_schema=@db AND table_name=@src;
SELECT COUNT(*) INTO @dst_exists FROM information_schema.tables WHERE table_schema=@db AND table_name=@dst;
SET @sql := NULL;
IF @src_exists = 1 AND @dst_exists = 0 THEN
  SET @sql := CONCAT('RENAME TABLE `', @src, '` TO `', @dst, '`');
ELSEIF @src_exists = 1 AND @dst_exists = 1 THEN
  SET @sql := CONCAT('INSERT IGNORE INTO `', @dst, '` SELECT * FROM `', @src, '`');
END IF;
IF @sql IS NOT NULL THEN PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt; END IF;

-- RENAME or COPY cms_block_templates -> botanical_page_template
SET @src := 'cms_block_templates';
SET @dst := 'botanical_page_template';
SELECT COUNT(*) INTO @src_exists FROM information_schema.tables WHERE table_schema=@db AND table_name=@src;
SELECT COUNT(*) INTO @dst_exists FROM information_schema.tables WHERE table_schema=@db AND table_name=@dst;
SET @sql := NULL;
IF @src_exists = 1 AND @dst_exists = 0 THEN
  SET @sql := CONCAT('RENAME TABLE `', @src, '` TO `', @dst, '`');
ELSEIF @src_exists = 1 AND @dst_exists = 1 THEN
  SET @sql := CONCAT('INSERT IGNORE INTO `', @dst, '` SELECT * FROM `', @src, '`');
END IF;
IF @sql IS NOT NULL THEN PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt; END IF;

-- boards_config -> botanical_board_config (create if not exists and copy data)
SET @src := 'boards_config';
SET @dst := 'botanical_board_config';
SELECT COUNT(*) INTO @src_exists FROM information_schema.tables WHERE table_schema=@db AND table_name=@src;
SELECT COUNT(*) INTO @dst_exists FROM information_schema.tables WHERE table_schema=@db AND table_name=@dst;

-- If destination does not exist, try to create LIKE source; otherwise, create minimal structure
IF @dst_exists = 0 THEN
  IF @src_exists = 1 THEN
    SET @sql := CONCAT('CREATE TABLE `', @dst, '` LIKE `', @src, '`');
  ELSE
    SET @sql := CONCAT('CREATE TABLE `', @dst, '` (
      id INT AUTO_INCREMENT PRIMARY KEY,
      name VARCHAR(255) NOT NULL,
      table_name VARCHAR(128) NOT NULL UNIQUE,
      description TEXT,
      use_category TINYINT(1) NOT NULL DEFAULT 0,
      use_comment TINYINT(1) NOT NULL DEFAULT 0,
      use_attachment TINYINT(1) NOT NULL DEFAULT 0,
      is_active TINYINT(1) NOT NULL DEFAULT 1,
      category_count INT NOT NULL DEFAULT 0,
      category_types TEXT,
      attachment_limit INT NOT NULL DEFAULT 0,
      use_rss TINYINT(1) NOT NULL DEFAULT 0,
      extra1 VARCHAR(255) NULL,
      extra2 VARCHAR(255) NULL,
      extra3 VARCHAR(255) NULL,
      extra4 VARCHAR(255) NULL,
      extra5 VARCHAR(255) NULL,
      extra6 VARCHAR(255) NULL,
      extra7 VARCHAR(255) NULL,
      extra8 VARCHAR(255) NULL,
      extra9 VARCHAR(255) NULL,
      extra10 VARCHAR(255) NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME NULL,
      INDEX idx_table_name (table_name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
  END IF;
  PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
END IF;

-- Copy data from boards_config if exists
IF @src_exists = 1 THEN
  SET @sql := CONCAT('INSERT IGNORE INTO `', @dst, '` SELECT * FROM `', @src, '`');
  PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
END IF;

-- Do NOT drop legacy tables in this migration to preserve data
-- Review and drop after thorough verification
