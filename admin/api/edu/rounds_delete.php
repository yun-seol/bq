<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';

header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'error'=>'DB 연결 실패'], JSON_UNESCAPED_UNICODE); exit; }

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$program_id = isset($_POST['program_id']) ? (int)$_POST['program_id'] : 0;
if ($id <= 0 || $program_id <= 0) { echo json_encode(['success'=>false,'error'=>'id, program_id required'], JSON_UNESCAPED_UNICODE); exit; }

try {
  $stmt = $pdo->prepare('DELETE FROM `edu_program_rounds` WHERE `id` = ? AND `program_id` = ?');
  $ok = $stmt->execute([$id,$program_id]);
  echo json_encode(['success'=>(bool)$ok]);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'error'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}
