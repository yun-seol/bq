<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'error'=>'DB connection failed']); exit; }

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { echo json_encode(['success'=>false,'error'=>'id required']); exit; }

try {
  $stmt = $pdo->prepare('SELECT * FROM `plants` WHERE `id` = ? LIMIT 1');
  $stmt->execute([$id]);
  $row = $stmt->fetch(PDO::FETCH_ASSOC);
  if (!$row) { echo json_encode(['success'=>false,'error'=>'not found']); exit; }
  $photos = [];
  try { $st = $pdo->prepare('SELECT * FROM `plant_photos` WHERE `plant_id` = ? ORDER BY sort_order, id'); $st->execute([$id]); $photos = $st->fetchAll(PDO::FETCH_ASSOC); } catch (Throwable $e) {}
  $tags = [];
  try {
    $st2 = $pdo->prepare('SELECT tag FROM `plant_tags` WHERE `plant_id` = ? ORDER BY tag');
    $st2->execute([$id]);
    $tags = array_map(fn($r)=>$r['tag'] ?? null, $st2->fetchAll(PDO::FETCH_ASSOC));
  } catch (Throwable $e) {}
  echo json_encode(['success'=>true,'item'=>$row,'photos'=>$photos,'tags'=>$tags], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
