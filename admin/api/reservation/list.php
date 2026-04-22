<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

$page = max(1, (int)($_GET['page'] ?? 1));
$size = min(100, max(1, (int)($_GET['size'] ?? 20)));
$offset = ($page - 1) * $size;

$start = isset($_GET['start_date']) ? (string)$_GET['start_date'] : '';
$end   = isset($_GET['end_date']) ? (string)$_GET['end_date'] : '';
$status = isset($_GET['status']) ? (string)$_GET['status'] : '';
$q = trim((string)($_GET['q'] ?? ''));

$where = '1=1'; $params=[];
if ($start !== '') { $where .= ' AND reserved_date >= ?'; $params[] = $start; }
if ($end   !== '') { $where .= ' AND reserved_date <= ?'; $params[] = $end; }
if ($status !== '') { $where .= ' AND status = ?'; $params[] = $status; }
if ($q !== '') { $where .= ' AND (name LIKE ? OR phone LIKE ? OR group_name LIKE ?)'; $params[]='%'.$q.'%'; $params[]='%'.$q.'%'; $params[]='%'.$q.'%'; }

$stmt = $pdo->prepare("SELECT COUNT(*) FROM group_reservations WHERE $where");
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();

$sql = "SELECT * FROM group_reservations WHERE $where ORDER BY reserved_date DESC, id DESC LIMIT $size OFFSET $offset";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['success'=>true,'items'=>$rows,'page'=>$page,'size'=>$size,'total'=>$total], JSON_UNESCAPED_UNICODE);
