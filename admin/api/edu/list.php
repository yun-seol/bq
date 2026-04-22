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
if ($q !== '') { $where .= ' AND (`title` LIKE ? OR `summary` LIKE ?)'; $params[] = '%'.$q.'%'; $params[] = '%'.$q.'%'; }

$total = (int)$pdo->prepare("SELECT COUNT(*) FROM `edu_programs` WHERE $where")->execute($params) ? (int)$pdo->query("SELECT COUNT(*) FROM `edu_programs` WHERE $where" )->fetchColumn() : 0;

$sql = "SELECT * FROM `edu_programs` WHERE $where ORDER BY `id` DESC LIMIT $size OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['success'=>true,'items'=>$rows,'page'=>$page,'size'=>$size,'total'=>$total], JSON_UNESCAPED_UNICODE);
