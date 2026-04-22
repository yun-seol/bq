<?php
/**
 * Setup Permissions for Botanical Garden Admin
 * This script creates the necessary permission tables
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/Database.php';

try {
    $db = Database::getInstance();
    
    // Create permissions table
    $db->query("
        CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "permissions` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `name` varchar(50) NOT NULL,
            `description` varchar(255) DEFAULT NULL,
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `name` (`name`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    
    // Create admin_permissions table
    $db->query("
        CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "admin_permissions` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `admin_id` int(11) NOT NULL,
            `permission_id` int(11) NOT NULL,
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `admin_permission` (`admin_id`, `permission_id`),
            KEY `permission_id` (`permission_id`),
            CONSTRAINT `fk_admin_permissions_admin` FOREIGN KEY (`admin_id`) REFERENCES `" . DB_PREFIX . "admins` (`id`) ON DELETE CASCADE,
            CONSTRAINT `fk_admin_permissions_permission` FOREIGN KEY (`permission_id`) REFERENCES `" . DB_PREFIX . "permissions` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    
    // Insert default permissions
    $defaultPermissions = [
        'view_dashboard' => 'View Dashboard',
        'manage_admins' => 'Manage Administrators',
        'manage_plants' => 'Manage Plants',
        'manage_categories' => 'Manage Categories',
        'manage_visitors' => 'Manage Visitors',
        'manage_settings' => 'Manage Settings',
        'view_reports' => 'View Reports',
        'manage_content' => 'Manage Content'
    ];
    
    foreach ($defaultPermissions as $name => $description) {
        $db->query("
            INSERT IGNORE INTO `" . DB_PREFIX . "permissions` (`name`, `description`)
            VALUES (?, ?)
        ", [$name, $description]);
    }
    
    // Grant all permissions to the first admin (admin user)
    $adminId = 1; // Assuming the first admin has ID 1
    
    // Get all permission IDs
    $permissions = $db->query("SELECT id FROM `" . DB_PREFIX . "permissions`")->results();
    
    foreach ($permissions as $permission) {
        $db->query("
            INSERT IGNORE INTO `" . DB_PREFIX . "admin_permissions` (`admin_id`, `permission_id`)
            VALUES (?, ?)
        ", [$adminId, $permission->id]);
    }
    
    echo "✅ Permission tables created successfully!\n";
    echo "✅ Default permissions added.\n";
    echo "✅ All permissions granted to admin user.\n";
    
} catch (PDOException $e) {
    die("Error setting up permissions: " . $e->getMessage() . "\n");
}

echo "\nSetup completed successfully!\n";
?>
