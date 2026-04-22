<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'error'=>'DB connection failed']); exit; }

$program_id = isset($_GET['program_id']) ? (int)$_GET['program_id'] : 0;
if ($program_id <= 0) { echo json_encode(['success'=>false,'error'=>'program_id required']); exit; }

$page = max(1, (int)($_GET['page'] ?? 1));
$size = min(100, max(1, (int)($_GET['size'] ?? 20)));
$offset = ($page - 1) * $size;

$stmt = $pdo->prepare('SELECT COUNT(*) FROM `edu_applications` WHERE `program_id` = ?');
$stmt->execute([$program_id]);
$total = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare('SELECT * FROM `edu_applications` WHERE `program_id` = ? ORDER BY id DESC LIMIT ? OFFSET ?');
$stmt->execute([$program_id, $size, $offset]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['success'=>true,'items'=>$rows,'page'=>$page,'size'=>$size,'total'=>$total], JSON_UNESCAPED_UNICODE);
