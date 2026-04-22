<?php
require_once __DIR__ . '/../config/Database.php';

// Function to create admin user
function createAdminUser($username, $password) {
    $db = Database::getInstance();
    
    try {
        // Check if admin table exists, if not create it
        $db->query("CREATE TABLE IF NOT EXISTS `" . DB_PREFIX . "admins` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `username` varchar(50) NOT NULL,
            `password` varchar(255) NOT NULL,
            `name` varchar(100) NOT NULL,
            `email` varchar(100) NOT NULL,
            `status` enum('active','inactive') NOT NULL DEFAULT 'active',
            `last_login` datetime DEFAULT NULL,
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` datetime DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `username` (`username`),
            UNIQUE KEY `email` (`email`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        
        // Check if admin already exists
        $db->query("SELECT id FROM `" . DB_PREFIX . "admins` WHERE username = ?", [$username]);
        if ($db->count() > 0) {
            return [
                'success' => false,
                'message' => 'Admin user already exists.'
            ];
        }
        
        // Hash the password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $name = 'Administrator';
        $email = 'admin@example.com';
        
        // Insert admin user
        $db->query("
            INSERT INTO `" . DB_PREFIX . "admins` 
            (username, password, name, email, status) 
            VALUES (?, ?, ?, ?, 'active')
        ", [$username, $hashedPassword, $name, $email]);
        
        if ($db->count() > 0) {
            return [
                'success' => true,
                'message' => 'Admin user created successfully!',
                'username' => $username,
                'password' => $password // Only for initial setup, in production never return the password
            ];
        }
        
        return [
            'success' => false,
            'message' => 'Failed to create admin user.'
        ];
        
    } catch (Exception $e) {
        return [
            'success' => false,
            'message' => 'Error: ' . $e->getMessage()
        ];
    }
}

// Create admin user with username 'admin' and password 'admin1234'
$result = createAdminUser('admin', 'admin1234');

// Output result
echo "<pre>";
print_r($result);
echo "</pre>";

// Provide login link
echo "<p><a href='login.php'>Go to Login Page</a></p>";
?>
