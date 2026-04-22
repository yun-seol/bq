<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

// 최신 N개(기본 10)
$size = min(100, max(1, (int)($_GET['size'] ?? 10)));

// 식물원소식 기본 테이블, 필요 시 ?table= 로 오버라이드
$tableParam = trim((string)($_GET['table'] ?? ''));
$table = ($tableParam !== '' && preg_match('/^[a-zA-Z0-9_]+$/', $tableParam)) ? $tableParam : 'botanical_notice_board';

// 테이블 존재 확인 후 컬럼 자동 매핑
try {
  $tblCheck = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
  $tblCheck->execute([$table]);
  if ((int)$tblCheck->fetchColumn() === 0) {
    echo json_encode(['success'=>true,'items'=>[]], JSON_UNESCAPED_UNICODE);
    exit;
  }
} catch (Throwable $e) {
  echo json_encode(['success'=>true,'items'=>[]], JSON_UNESCAPED_UNICODE);
  exit;
}

// 컬럼 자동 매핑
try {
  $colStmt = $pdo->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
  $colStmt->execute([$table]);
  $cols = array_map(function($r){ return strtolower($r['COLUMN_NAME']); }, $colStmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
} catch (Throwable $e) {
  echo json_encode(['success'=>true,'items'=>[]], JSON_UNESCAPED_UNICODE);
  exit;
}
$has = function($names) use ($cols){ foreach ((array)$names as $n){ if (in_array(strtolower($n), $cols, true)) return $n; } return null; };

$colId = $has(['id','idx','wr_id','post_id','uid']) ?: 'id';
$colTitle = $has(['title','subject']) ?: null;
$colUser = $has(['username','writer','author','name']) ?: null;
$colViews = $has(['view_count','views','hit','readcount']) ?: null;
$colCreated = $has(['created_at','regdate','created','write_date','wr_datetime','writedate']) ?: null;
$colContent = $has(['content','body','message','wr_content']) ?: null;
$colSummary = $has(['summary','excerpt','description']) ?: null;
$colImage = $has(['image_url','thumbnail','thumb','image','img_url']) ?: null;

$select = ["`{$colId}` AS id"];
if ($colTitle)  $select[] = "`{$colTitle}` AS title"; else $select[] = "'' AS title";
if ($colUser)   $select[] = "`{$colUser}` AS username"; else $select[] = "'관리자' AS username";
if ($colViews)  $select[] = "`{$colViews}` AS views"; else $select[] = "0 AS views";
if ($colCreated)$select[] = "`{$colCreated}` AS created_at"; else $select[] = "NULL AS created_at";
if ($colContent)$select[] = "`{$colContent}` AS content"; else $select[] = "'' AS content";
if ($colSummary)$select[] = "`{$colSummary}` AS summary"; else $select[] = "'' AS summary";
if ($colImage)  $select[] = "`{$colImage}` AS image_url"; else $select[] = "'' AS image_url";

$order = [];
if ($colCreated) $order[] = "`{$colCreated}` DESC"; else $order[] = "`{$colId}` DESC";

try {
  $sql = "SELECT ".implode(',', $select)." FROM `{$table}` ORDER BY ".implode(',', $order)." LIMIT {$size}";
  $st = $pdo->prepare($sql);
  $st->execute();
  $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
  echo json_encode(['success'=>true,'items'=>$rows], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}

