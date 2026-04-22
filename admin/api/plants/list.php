<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'error'=>'DB connection failed']); exit; }

$page = max(1, (int)($_GET['page'] ?? 1));
$size = min(100, max(1, (int)($_GET['size'] ?? 20)));
$offset = ($page - 1) * $size;
$q = trim((string)($_GET['q'] ?? ''));

$where = '1=1'; $params=[];
if ($q !== '') { $where .= ' AND (`korean_name` LIKE ? OR `english_name` LIKE ? OR `scientific_name` LIKE ?)'; $params = array_merge($params, ['%'.$q.'%','%'.$q.'%','%'.$q.'%']); }

$stmt = $pdo->prepare("SELECT COUNT(*) FROM `plants` WHERE $where");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();

$sql = "SELECT p.*, (
  SELECT GROUP_CONCAT(t.tag ORDER BY t.tag SEPARATOR ',')
  FROM plant_tags t WHERE t.plant_id = p.id
) AS tags
FROM `plants` p
WHERE $where
ORDER BY p.`id` DESC
LIMIT $size OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['success'=>true,'items'=>$rows,'page'=>$page,'size'=>$size,'total'=>$total], JSON_UNESCAPED_UNICODE);
