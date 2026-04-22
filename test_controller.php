<?php
// Mock necessary parts
define('DB_PREFIX', 'botanical_');

// Mock Database class
class Database {
    public function query($sql, $params = []) {
        return new class {
            public function first() { return (object)['id'=>1, 'content'=>'old content', 'audio_path'=>'test.mp3']; }
            public function results() { return []; }
            public function lastInsertId() { return 1; }
        };
    }
    public static function getInstance() { return new self(); }
    public function getConnection() { return new PDO('sqlite::memory:'); }
}

// Mock BaseController
class BaseController {
    protected $db;
    protected $requestMethod = 'PUT';
    protected $userId = 1;
    protected $userRole = 'admin';  
    protected $requireAuth = false; // Disable auth for test
    public function __construct() { $this->db = new Database(); }
    protected function authenticate() { return true; }
    protected function isAuthorized() { return true; }
    protected function getRequestData() { return ['content' => 'new content', 'title' => 'Title']; }
    protected function sendResponse($code, $data) { echo "Response: $code\n"; print_r($data); exit; }
    protected function sendError($msg, $err=[], $code=400) { echo "Error: $code - $msg\n"; print_r($err); exit; } // Fixed to match signature
    protected function sendSuccess($data, $msg='') { echo "Success: $msg\n"; print_r($data); exit; }
    protected function validate($data, $rules) { return []; }
}

// Include the file to test
require_once __DIR__ . '/admin/api/MessageController.php';

echo "Instantiating MessageController...\n";
$controller = new MessageController();
echo "Calling put(1)...\n";

// Mocking $_GET for fallback if needed
$_GET['id'] = 1;

if (method_exists($controller, 'put')) {
    $controller->put(1);
} else {
    echo "Method put does not exist!\n";
}
