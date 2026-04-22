<?php
require_once __DIR__ . '/../../config/Database.php';
header('Content-Type: application/json; charset=utf-8');
$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) { $data = $_POST; }
$rating = isset($data['rating']) ? (int)$data['rating'] : 0;
if ($rating < 1 || $rating > 5) { http_response_code(400); echo json_encode(['ok'=>false,'error'=>'invalid']); exit; }
$comment = isset($data['comment']) ? trim((string)$data['comment']) : '';
if (strlen($comment) > 5000) { $comment = substr($comment, 0, 5000); }

// Normalize page path
$page_path_raw = isset($data['page_path']) ? (string)$data['page_path'] : '';
if ($page_path_raw === '') {
  $ref = isset($_SERVER['HTTP_REFERER']) ? (string)$_SERVER['HTTP_REFERER'] : '';
  $page_path_raw = $ref;
}
$p = parse_url($page_path_raw, PHP_URL_PATH);
if (!$p || $p === '') { $p = '/'; }
// remove index.php
if (substr($p, -10) === '/index.php') { $p = substr($p, 0, -10); }
if ($p !== '/' && substr($p, -1) === '/') { $p = rtrim($p, '/'); }
$page_path = substr($p, 0, 255);
$page_title = isset($data['page_title']) ? substr(trim((string)$data['page_title']), 0, 255) : null;
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255);
$pdo = Database::getInstance()->getConnection();
$pdo->exec("CREATE TABLE IF NOT EXISTS " . DB_PREFIX . "uservotes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  page_path VARCHAR(255) NOT NULL,
  page_title VARCHAR(255) NULL,
  rating TINYINT NOT NULL,
  comment TEXT NULL,
  ip VARCHAR(45) NULL,
  ua VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_page_path (page_path),
  INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$stmt = $pdo->prepare("INSERT INTO " . DB_PREFIX . "uservotes (page_path,page_title,rating,comment,ip,ua) VALUES (?,?,?,?,?,?)");
$stmt->execute([$page_path, $page_title, $rating, $comment, $ip, $ua]);
echo json_encode(['ok'=>true,'id'=>$pdo->lastInsertId()]);
