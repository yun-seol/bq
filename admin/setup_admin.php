<?php
/**
 * Setup Admin User and Login Logging
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/Database.php';

try {
    $db = Database::getInstance();
    
    // Create admin_logs table if not exists
    $db->query("
        CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "admin_logs` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `admin_id` int(11) DEFAULT NULL,
            `username` varchar(50) NOT NULL,
            `ip_address` varchar(45) NOT NULL,
            `user_agent` varchar(255) DEFAULT NULL,
            `status` enum('success','failed') NOT NULL,
            `attempted_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `admin_id` (`admin_id`),
            KEY `username` (`username`),
            KEY `attempted_at` (`attempted_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    
    echo "✅ Admin logs table created successfully!\n";
    
    // Check if admin user already exists
    $admin = $db->query("SELECT id FROM `" . DB_PREFIX . "admins` WHERE username = 'admin' LIMIT 1")->first();
    
    if ($admin) {
        echo "ℹ️ Admin user already exists. Updating password...\n";
        $adminId = $admin->id;
    } else {
        // Create admin user
        $db->query("
            INSERT INTO `" . DB_PREFIX . "admins` 
            (username, password, name, email, status, created_at) 
            VALUES (?, ?, ?, ?, 'active', NOW())
        ", [
            'admin',
            password_hash('admin1234', PASSWORD_DEFAULT),
            'Administrator',
            'admin@example.com'
        ]);
        
        $adminId = $db->lastInsertId();
        echo "✅ Admin user created successfully!\n";
    }
    
    // Update admin password (in case it was changed or needs to be reset)
    $db->query("
        UPDATE `" . DB_PREFIX . "admins` 
        SET password = ?, updated_at = NOW() 
        WHERE id = ?
    ", [
        password_hash('admin1234', PASSWORD_DEFAULT),
        $adminId
    ]);
    
    echo "✅ Admin password has been set to: admin1234\n";
    
    // Grant all permissions to admin
    $db->query("DELETE FROM `" . DB_PREFIX . "admin_permissions` WHERE admin_id = ?", [$adminId]);
    
    $permissions = $db->query("SELECT id FROM `" . DB_PREFIX . "permissions`")->results();
    
    foreach ($permissions as $permission) {
        $db->query("
            INSERT IGNORE INTO `" . DB_PREFIX . "admin_permissions` 
            (admin_id, permission_id, created_at) 
            VALUES (?, ?, NOW())
        ", [$adminId, $permission->id]);
    }
    
    echo "✅ All permissions granted to admin user.\n";
    
    echo "\nSetup completed successfully!\n";
    echo "You can now log in with:\n";
    echo "Username: admin\n";
    echo "Password: admin1234\n";
    
} catch (Exception $e) {
    die("Error setting up admin: " . $e->getMessage() . "\n");
}
?>
