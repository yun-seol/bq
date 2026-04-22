<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'error'=>'DB connection failed']); exit; }

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;

$data = $_POST;
if (empty($data) && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
  $raw = file_get_contents('php://input');
  $data = json_decode($raw, true) ?: [];
}
if ($id <= 0 && isset($data['id'])) {
  $id = (int)$data['id'];
}
if ($id <= 0) { echo json_encode(['success'=>false,'error'=>'id required']); exit; }

$fields = [
  'title','target','apply_start','apply_end','place','fee','capacity','run_start','run_end','apply_method',
  'cancel_until','contact_phone','selection_method','summary','materials','description','image_url','thumbnail_url'
];
$set = [];$vals=[];
foreach ($fields as $f) {
  if (array_key_exists($f,$data)) { $set[] = '`'.$f.'` = ?'; $vals[] = $data[$f]; }
}
$set[] = '`updated_at` = CURRENT_TIMESTAMP';

try {
  $vals[] = $id;
  $sql = 'UPDATE `edu_programs` SET '.implode(', ',$set).' WHERE `id` = ?';
  $stmt = $pdo->prepare($sql);
  $ok = $stmt->execute($vals);
  echo json_encode(['success'=>(bool)$ok,'affected'=>$stmt->rowCount()]);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
