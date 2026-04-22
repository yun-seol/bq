<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'error'=>'DB connection failed']); exit; }

// Expecting form-data or JSON fields
$data = $_POST;
if (empty($data) && $_SERVER['CONTENT_TYPE'] ?? '' === 'application/json') {
  $raw = file_get_contents('php://input');
  $data = json_decode($raw, true) ?: [];
}

$fields = [
  'title','target','apply_start','apply_end','place','fee','capacity','run_start','run_end','apply_method',
  'cancel_until','contact_phone','selection_method','summary','materials','description','image_url','thumbnail_url'
];
$insert = [];$params=[];
foreach ($fields as $f) { if (array_key_exists($f,$data)) { $insert[$f] = $data[$f]; } }

if (!isset($insert['title']) || trim((string)$insert['title'])==='') { echo json_encode(['success'=>false,'error'=>'title required']); exit; }

try {
  $cols = array_map(fn($c)=>'`'.$c.'`', array_keys($insert));
  $place = rtrim(str_repeat('?,', count($insert)), ',');
  $sql = 'INSERT INTO `edu_programs` ('.implode(',', $cols).') VALUES ('.$place.')';
  $stmt = $pdo->prepare($sql);
  $ok = $stmt->execute(array_values($insert));
  echo json_encode(['success'=>(bool)$ok,'id'=>$pdo->lastInsertId()]);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
