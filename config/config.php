<?php
// Database configuration
define('DB_HOST', 'localhost'); // Database host
define('DB_NAME', 'your_database_name'); // Database name
define('DB_USER', 'your_username'); // Database username
define('DB_PASS', 'your_password'); // Database password
define('DB_CHARSET', 'utf8mb4'); // Database charset

// API Key for authentication
define('API_KEY', 'your_api_key_here'); // Replace with your actual API key

// Other configurations
define('SITE_URL', 'http://localhost/plant'); // Base URL of the site
define('UPLOAD_PATH', '/home/plant/html/uploads/'); // Path for file uploads
define('MAX_FILE_SIZE', 10 * 1024 * 1024); // Max file size in bytes (10MB)

// Error reporting (set to 0 for production)
ini_set('display_errors', 1);
error_reporting(E_ALL);
?>
