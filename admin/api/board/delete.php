<?php
// Admin Board Delete API (cascade delete: post + related attachments)
require_once __DIR__ . '/../../config/Database.php';

header('Content-Type: application/json; charset=utf-8');

try { $db = Database::getInstance(); $pdo = $db->getConnection(); } catch (Exception $e) { echo json_encode(['success'=>false,'error'=>'DB connection failed']); exit; }

$table = $_POST['table'] ?? '';
$pk    = $_POST['pk'] ?? 'wr_id';
$id    = isset($_POST['id']) ? $_POST['id'] : null;

if (!is_string($table) || $table === '' || $id === null || $id === '') {
  echo json_encode(['success'=>false,'error'=>'table and id required']);
  exit;
}

// Sanitize table and pk
$table = str_replace(['`','"'], '', $table);
$pk    = str_replace(['`','"'], '', $pk);

try {
  $pdo->beginTransaction();

  // If this is a board table like xxx_board, also clean up xxx_images and xxx_files
  $imagesDeleted = 0; $filesDeleted = 0;
  if (preg_match('/_board$/', $table)) {
    $base = preg_replace('/_board$/', '', $table);
    $imgTbl  = $base . '_images';
    $fileTbl = $base . '_files';
    // Try delete related rows; ignore if tables don't exist
    try {
      $stmt = $pdo->prepare('DELETE FROM `'.$imgTbl.'` WHERE post_id = ?');
      $stmt->execute([$id]);
      $imagesDeleted = $stmt->rowCount();
    } catch (Throwable $e) { /* ignore */ }
    try {
      $stmt = $pdo->prepare('DELETE FROM `'.$fileTbl.'` WHERE post_id = ?');
      $stmt->execute([$id]);
      $filesDeleted = $stmt->rowCount();
    } catch (Throwable $e) { /* ignore */ }
  }

  // Delete main post
  $stmt = $pdo->prepare('DELETE FROM `'.$table.'` WHERE `'.$pk.'` = ?');
  $ok = $stmt->execute([$id]);
  $affected = $stmt->rowCount();

  $pdo->commit();
  echo json_encode(['success'=>(bool)$ok, 'affected'=>$affected, 'images_deleted'=>$imagesDeleted, 'files_deleted'=>$filesDeleted]);
} catch (Throwable $e) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  echo json_encode(['success'=>false,'error'=>$e->getMessage()]);
}
