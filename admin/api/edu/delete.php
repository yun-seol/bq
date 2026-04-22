<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'error'=>'DB connection failed']); exit; }

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) { echo json_encode(['success'=>false,'error'=>'id required']); exit; }

try {
  $pdo->beginTransaction();
  // 신청자도 함께 삭제 (FK ON DELETE CASCADE 이므로 본문만 지워도 됨)
  $stmt = $pdo->prepare('DELETE FROM `edu_programs` WHERE `id` = ?');
  $ok = $stmt->execute([$id]);
  $affected = $stmt->rowCount();
  $pdo->commit();
  echo json_encode(['success'=>(bool)$ok,'affected'=>$affected]);
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
