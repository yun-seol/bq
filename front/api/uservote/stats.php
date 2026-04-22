<?php
require_once __DIR__ . '/../../config/Database.php';
header('Content-Type: application/json; charset=utf-8');
$pdo = Database::getInstance()->getConnection();

// Ensure table exists (idempotent)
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

$page_path = isset($_GET['page_path']) ? trim($_GET['page_path']) : '';
$months = isset($_GET['months']) ? max(1, min(36, (int)$_GET['months'])) : 12;

if ($page_path !== '') {
  // Per-page summary
  $summary = $pdo->prepare("SELECT COUNT(*) AS cnt, ROUND(AVG(rating),2) AS avg_rating FROM " . DB_PREFIX . "uservotes WHERE page_path = ?");
  $summary->execute([$page_path]);
  $sum = $summary->fetch(PDO::FETCH_ASSOC) ?: ['cnt'=>0,'avg_rating'=>null];

  $dist = $pdo->prepare("SELECT rating, COUNT(*) AS c FROM " . DB_PREFIX . "uservotes WHERE page_path = ? GROUP BY rating ORDER BY rating DESC");
  $dist->execute([$page_path]);
  $distribution = $dist->fetchAll(PDO::FETCH_ASSOC) ?: [];

  $monthly = $pdo->prepare(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS cnt, ROUND(AVG(rating),2) AS avg_rating
     FROM " . DB_PREFIX . "uservotes
     WHERE page_path = ?
     GROUP BY ym
     ORDER BY ym DESC
     LIMIT $months"
  );
  $monthly->execute([$page_path]);
  $monthly_rows = $monthly->fetchAll(PDO::FETCH_ASSOC) ?: [];

  echo json_encode([
    'ok' => true,
    'page_path' => $page_path,
    'total' => (int)($sum['cnt'] ?? 0),
    'avg_rating' => isset($sum['avg_rating']) ? (float)$sum['avg_rating'] : null,
    'distribution' => $distribution,
    'monthly' => $monthly_rows,
  ]);
  exit;
}

// Global top pages (optional overview)
$top = $pdo->query(
  "SELECT page_path,
          COUNT(*) AS cnt,
          ROUND(AVG(rating),2) AS avg_rating
   FROM " . DB_PREFIX . "uservotes
   GROUP BY page_path
   ORDER BY cnt DESC
   LIMIT 50"
)->fetchAll(PDO::FETCH_ASSOC) ?: [];

$monthlyAll = $pdo->query(
  "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym,
          COUNT(*) AS cnt,
          ROUND(AVG(rating),2) AS avg_rating
   FROM " . DB_PREFIX . "uservotes
   GROUP BY ym
   ORDER BY ym DESC
   LIMIT $months"
)->fetchAll(PDO::FETCH_ASSOC) ?: [];

echo json_encode([
  'ok' => true,
  'top_pages' => $top,
  'monthly' => $monthlyAll,
]);
