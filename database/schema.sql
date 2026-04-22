-- Create the menus table for menu management
CREATE TABLE IF NOT EXISTS `botanical_menus` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `url` varchar(255) DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `icon` varchar(50) DEFAULT NULL,
  `is_admin` tinyint(1) NOT NULL DEFAULT 0,
  `is_login_required` tinyint(1) NOT NULL DEFAULT 0,
  `level` int(11) NOT NULL DEFAULT 0,
  `children_count` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `parent_id` (`parent_id`),
  KEY `status` (`status`),
  KEY `sort_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Create the admins table for admin management
CREATE TABLE IF NOT EXISTS `botanical_admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `role` enum('super','admin','editor') NOT NULL DEFAULT 'editor',
  `status` enum('active','inactive','suspended') NOT NULL DEFAULT 'active',
  `api_key` varchar(64) DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `last_ip` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `api_key` (`api_key`),
  KEY `status` (`status`),
  KEY `role` (`role`),
  FULLTEXT KEY `ft_name_username_email` (`name`, `username`, `email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Create the banners table for banner management
CREATE TABLE IF NOT EXISTS `botanical_banners` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `link_url` varchar(255) DEFAULT NULL,
  `target` enum('_self','_blank') NOT NULL DEFAULT '_self',
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `is_active` (`is_active`),
  KEY `sort_order` (`sort_order`),
  KEY `start_date` (`start_date`),
  KEY `end_date` (`end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Create the boards table for board management
CREATE TABLE IF NOT EXISTS `botanical_boards` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `table_name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `use_category` tinyint(1) NOT NULL DEFAULT 0,
  `use_comment` tinyint(1) NOT NULL DEFAULT 0,
  `use_attachment` tinyint(1) NOT NULL DEFAULT 0,
  `list_per_page` int(11) NOT NULL DEFAULT 10,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `table_name` (`table_name`),
  KEY `is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Create the board_posts table for board posts
CREATE TABLE IF NOT EXISTS `botanical_board_posts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `board_id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `username` varchar(100) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `content` longtext DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `view_count` int(11) NOT NULL DEFAULT 0,
  `comment_count` int(11) NOT NULL DEFAULT 0,
  `is_notice` tinyint(1) NOT NULL DEFAULT 0,
  `is_secret` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('publish','pending','private','trash') NOT NULL DEFAULT 'publish',
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `board_id` (`board_id`),
  KEY `category_id` (`category_id`),
  KEY `parent_id` (`parent_id`),
  KEY `user_id` (`user_id`),
  KEY `status` (`status`),
  KEY `is_notice` (`is_notice`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Create the board_categories table for board categories
CREATE TABLE IF NOT EXISTS `botanical_board_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `board_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `board_id` (`board_id`),
  KEY `is_active` (`is_active`),
  KEY `sort_order` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Create the board_comments table for board comments
CREATE TABLE IF NOT EXISTS `botanical_board_comments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `post_id` int(11) NOT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `username` varchar(100) DEFAULT NULL,
  `content` text NOT NULL,
  `password` varchar(255) DEFAULT NULL,
  `is_secret` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('publish','pending','spam','trash') NOT NULL DEFAULT 'publish',
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `post_id` (`post_id`),
  KEY `parent_id` (`parent_id`),
  KEY `user_id` (`user_id`),
  KEY `status` (`status`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Create the board_attachments table for board attachments
CREATE TABLE IF NOT EXISTS `botanical_board_attachments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `post_id` int(11) NOT NULL,
  `original_name` varchar(255) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_size` int(11) NOT NULL,
  `file_type` varchar(100) NOT NULL,
  `download_count` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `post_id` (`post_id`),
  KEY `file_type` (`file_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Create the events table for event management
CREATE TABLE IF NOT EXISTS `botanical_events` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `view_count` int(11) NOT NULL DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `start_date` (`start_date`),
  KEY `end_date` (`end_date`),
  KEY `is_featured` (`is_featured`),
  KEY `is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Create the main_images table for main image management
CREATE TABLE IF NOT EXISTS `botanical_main_images` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `image_url` varchar(255) NOT NULL,
  `link_url` varchar(255) DEFAULT NULL,
  `target` enum('_self','_blank') NOT NULL DEFAULT '_self',
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `is_active` (`is_active`),
  KEY `sort_order` (`sort_order`),
  KEY `start_date` (`start_date`),
  KEY `end_date` (`end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Create the popups table for popup management
CREATE TABLE IF NOT EXISTS `botanical_popups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `content` text DEFAULT NULL,
  `width` int(11) DEFAULT NULL,
  `height` int(11) DEFAULT NULL,
  `position_x` int(11) DEFAULT NULL,
  `position_y` int(11) DEFAULT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `is_show_close_button` tinyint(1) NOT NULL DEFAULT 1,
  `is_show_today` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `is_active` (`is_active`),
  KEY `start_date` (`start_date`),
  KEY `end_date` (`end_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Create the popup_show_logs table for popup show logs
CREATE TABLE IF NOT EXISTS `botanical_popup_show_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `popup_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `popup_id` (`popup_id`),
  KEY `user_id` (`user_id`),
  KEY `ip_address` (`ip_address`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Create the statistics table for site statistics
CREATE TABLE IF NOT EXISTS `botanical_statistics` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `visit_date` date NOT NULL,
  `visit_time` time NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `user_agent` text DEFAULT NULL,
  `referer` text DEFAULT NULL,
  `page_url` text DEFAULT NULL,
  `page_title` varchar(255) DEFAULT NULL,
  `is_bot` tinyint(1) NOT NULL DEFAULT 0,
  `bot_name` varchar(100) DEFAULT NULL,
  `os` varchar(50) DEFAULT NULL,
  `browser` varchar(50) DEFAULT NULL,
  `device` enum('desktop','mobile','tablet') DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `session_id` varchar(100) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `visit_date` (`visit_date`),
  KEY `ip_address` (`ip_address`),
  KEY `is_bot` (`is_bot`),
  KEY `os` (`os`),
  KEY `browser` (`browser`),
  KEY `device` (`device`),
  KEY `country` (`country`),
  KEY `session_id` (`session_id`),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Create the admin_logs table for admin action logs
CREATE TABLE IF NOT EXISTS `botanical_admin_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) NOT NULL,
  `action` varchar(50) NOT NULL,
  `target_id` int(11) DEFAULT NULL,
  `target_type` varchar(50) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `data` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `admin_id` (`admin_id`),
  KEY `action` (`action`),
  KEY `target` (`target_id`, `target_type`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Create the admin_login_logs table for admin login logs
CREATE TABLE IF NOT EXISTS `botanical_admin_login_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `status` enum('success','failed') NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `admin_id` (`admin_id`),
  KEY `username` (`username`),
  KEY `status` (`status`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Create the system_settings table for system settings
CREATE TABLE IF NOT EXISTS `botanical_system_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` longtext DEFAULT NULL,
  `setting_group` varchar(50) DEFAULT 'general',
  `is_public` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`),
  KEY `setting_group` (`setting_group`),
  KEY `is_public` (`is_public`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Insert default admin user
INSERT IGNORE INTO `botanical_admins` (`username`, `password`, `name`, `email`, `role`, `status`, `created_at`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@example.com', 'super', 'active', NOW());

-- Insert default system settings
INSERT IGNORE INTO `botanical_system_settings` (`setting_key`, `setting_value`, `setting_group`, `is_public`) VALUES
('site_name', 'Botanical Garden', 'general', 1),
('site_description', 'Beautiful Botanical Garden Management System', 'general', 1),
('site_keywords', 'botanical, garden, plants, flowers', 'general', 1),
('admin_email', 'admin@example.com', 'general', 0),
('items_per_page', '10', 'general', 0),
('maintenance_mode', '0', 'general', 1),
('maintenance_message', 'Site is under maintenance. Please check back later.', 'general', 1),
('date_format', 'Y-m-d', 'general', 1),
('time_format', 'H:i:s', 'general', 1),
('timezone', 'Asia/Seoul', 'general', 1);

-- Add fulltext indexes if they don't exist
SET @dbname = DATABASE();

-- For botanical_menus
SET @table_name = 'botanical_menus';
SET @index_name = 'ft_name';
SET @column_name = 'name';
SET @sql = CONCAT('ALTER TABLE `', @table_name, '` ADD FULLTEXT KEY `', @index_name, '` (`', @column_name, '`)');

SELECT COUNT(1) INTO @index_exists
FROM information_schema.statistics
WHERE table_schema = @dbname
  AND table_name = @table_name
  AND index_name = @index_name;

SET @sql = IF(@index_exists = 0, @sql, CONCAT('SELECT "Index ', @index_name, ' already exists on ', @table_name, '" AS message'));

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- For botanical_banners
SET @table_name = 'botanical_banners';
SET @index_name = 'ft_title_description';
SET @column_list = 'title,description';
SET @sql = CONCAT('ALTER TABLE `', @table_name, '` ADD FULLTEXT KEY `', @index_name, '` (', @column_list, ')');

SELECT COUNT(1) INTO @index_exists
FROM information_schema.statistics
WHERE table_schema = @dbname
  AND table_name = @table_name
  AND index_name = @index_name;

SET @sql = IF(@index_exists = 0, @sql, CONCAT('SELECT "Index ', @index_name, ' already exists on ', @table_name, '" AS message'));

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- For botanical_boards
SET @table_name = 'botanical_boards';
SET @index_name = 'ft_name_description';
SET @column_list = 'name,description';
SET @sql = CONCAT('ALTER TABLE `', @table_name, '` ADD FULLTEXT KEY `', @index_name, '` (', @column_list, ')');

SELECT COUNT(1) INTO @index_exists
FROM information_schema.statistics
WHERE table_schema = @dbname
  AND table_name = @table_name
  AND index_name = @index_name;

SET @sql = IF(@index_exists = 0, @sql, CONCAT('SELECT "Index ', @index_name, ' already exists on ', @table_name, '" AS message'));

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- For botanical_board_posts
SET @table_name = 'botanical_board_posts';
SET @index_name = 'ft_title_content';
SET @column_list = 'title,content';
SET @sql = CONCAT('ALTER TABLE `', @table_name, '` ADD FULLTEXT KEY `', @index_name, '` (', @column_list, ')');

SELECT COUNT(1) INTO @index_exists
FROM information_schema.statistics
WHERE table_schema = @dbname
  AND table_name = @table_name
  AND index_name = @index_name;

SET @sql = IF(@index_exists = 0, @sql, CONCAT('SELECT "Index ', @index_name, ' already exists on ', @table_name, '" AS message'));

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- For botanical_events
SET @table_name = 'botanical_events';
SET @index_name = 'ft_title_description_content';
SET @column_list = 'title,description,content';
SET @sql = CONCAT('ALTER TABLE `', @table_name, '` ADD FULLTEXT KEY `', @index_name, '` (', @column_list, ')');

SELECT COUNT(1) INTO @index_exists
FROM information_schema.statistics
WHERE table_schema = @dbname
  AND table_name = @table_name
  AND index_name = @index_name;

SET @sql = IF(@index_exists = 0, @sql, CONCAT('SELECT "Index ', @index_name, ' already exists on ', @table_name, '" AS message'));

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- For botanical_popups
SET @table_name = 'botanical_popups';
SET @index_name = 'ft_title_content';
SET @column_list = 'title,content';
SET @sql = CONCAT('ALTER TABLE `', @table_name, '` ADD FULLTEXT KEY `', @index_name, '` (', @column_list, ')');

SELECT COUNT(1) INTO @index_exists
FROM information_schema.statistics
WHERE table_schema = @dbname
  AND table_name = @table_name
  AND index_name = @index_name;

SET @sql = IF(@index_exists = 0, @sql, CONCAT('SELECT "Index ', @index_name, ' already exists on ', @table_name, '" AS message'));

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;
