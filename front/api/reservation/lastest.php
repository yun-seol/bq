<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

// 최신 N개(기본 10)
$size = min(100, max(1, (int)($_GET['size'] ?? 10)));

$table = 'edu_programs';
$tblCheck = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
$tblCheck->execute([$table]);
if ((int)$tblCheck->fetchColumn() === 0) {
  echo json_encode(['success'=>true,'items'=>[]], JSON_UNESCAPED_UNICODE);
  exit;
}
$colStmt = $pdo->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
$colStmt->execute([$table]);
$cols = array_map(function($r){ return strtolower($r['COLUMN_NAME']); }, $colStmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
$has = function($names) use ($cols){ foreach ((array)$names as $n){ if (in_array(strtolower($n), $cols, true)) return $n; } return null; };

$colId   = $has(['id']) ?: 'id';
$colTitle= $has(['title']) ?: null;
$colSub  = $has(['target']) ?: null;
$colImg  = $has(['thumbnail_url','image_url']) ?: null;
$colDesc = $has(['summary','description']) ?: null;
$colStart= $has(['run_start']) ?: null;
$colEnd  = $has(['run_end']) ?: null;
$colCreated = $has(['created_at','updated_at']) ?: null;

$select = ["`{$colId}` AS id"];
if ($colTitle)  $select[] = "`{$colTitle}` AS title"; else $select[] = "'' AS title";
if ($colSub)    $select[] = "`{$colSub}` AS subtitle"; else $select[] = "'' AS subtitle";
if ($colImg)    $select[] = "`{$colImg}` AS image_url"; else $select[] = "'' AS image_url";
if ($colDesc)   $select[] = "`{$colDesc}` AS description"; else $select[] = "'' AS description";
if ($colStart)  $select[] = "`{$colStart}` AS run_start"; else $select[] = "NULL AS run_start";
if ($colEnd)    $select[] = "`{$colEnd}` AS run_end"; else $select[] = "NULL AS run_end";
if ($colCreated)$select[] = "`{$colCreated}` AS created_at"; else $select[] = "NULL AS created_at";

$order = $colCreated ? "`{$colCreated}` DESC" : "`{$colId}` DESC";

try {
  $sql = "SELECT ".implode(',', $select)." FROM `{$table}` ORDER BY {$order} LIMIT {$size}";
  $st = $pdo->prepare($sql);
  $st->execute();
  $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
  echo json_encode(['success'=>true,'items'=>$rows], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}

