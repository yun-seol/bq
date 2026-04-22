<?php
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

// 최신 N개 단순 반환 (기본 10)
$size = min(100, max(1, (int)($_GET['size'] ?? ($_GET['limit'] ?? 10))));

// 실제 테이블과 컬럼 자동 매핑
$table = 'plants';
// 테이블 존재 확인: 없으면 빈 배열 반환
$tblCheck = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
$tblCheck->execute([$table]);
if ((int)$tblCheck->fetchColumn() === 0) {
  echo json_encode(['success'=>true,'items'=>[]], JSON_UNESCAPED_UNICODE);
  exit;
}
try {
  $colStmt = $pdo->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
  $colStmt->execute([$table]);
  $cols = array_map(function($r){ return strtolower($r['COLUMN_NAME']); }, $colStmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
} catch (Throwable $e) {
  echo json_encode(['success'=>true,'items'=>[]], JSON_UNESCAPED_UNICODE);
  exit;
}
$has = function($names) use ($cols){ foreach ((array)$names as $n){ if (in_array(strtolower($n), $cols, true)) return $n; } return null; };

$colId   = $has(['id','plant_id']) ?: 'id';
$colName = $has(['korean_name','common_name','name','title']) ?: null;
$colSci  = $has(['scientific_name','english_name']) ?: null;
$colImg  = $has(['thumb_url','image_url','thumbnail_url','img_url','photo_url','photo','image']) ?: null;
$colDesc = $has(['summary','description','content','note']) ?: null;
$colCreated = $has(['created_at','created','regdate','writedate']) ?: null;

// 대표 이미지: plant_photos 테이블 감지 및 서브쿼리 구성
$photoExpr = null;
try {
  $photosTable = 'plant_photos';
  $tblCheck2 = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
  $tblCheck2->execute([$photosTable]);
  if ((int)$tblCheck2->fetchColumn() > 0) {
    $pColStmt = $pdo->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
    $pColStmt->execute([$photosTable]);
    $pcols = array_map(function($r){ return strtolower($r['COLUMN_NAME']); }, $pColStmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
    $phas = function($names) use ($pcols){ foreach ((array)$names as $n){ if (in_array(strtolower($n), $pcols, true)) return $n; } return null; };
    $pFK = $phas(['plant_id','pid','plant','plantid']);
    $pUrl= $phas(['image_url','thumbnail_url','img_url','photo_url','photo','image','file_url','file_path','path','stored_path']);
    $pIsMain = $phas(['is_main','main','representative','is_representative']);
    $pSort = $phas(['sort_order','sort','ord','rank','position']);
    $pCreated = $phas(['created_at','created','regdate','writedate','upload_date']);
    $pId = $phas(['id','photo_id']) ?: 'id';
    if ($pFK && $pUrl) {
      $orderParts = [];
      if ($pIsMain) $orderParts[] = "`{$pIsMain}` DESC";
      if ($pSort)   $orderParts[] = "`{$pSort}` ASC";
      if ($pCreated)$orderParts[] = "`{$pCreated}` DESC";
      $orderParts[] = "`{$pId}` ASC";
      $orderSql = implode(', ', $orderParts);
      $photoExpr = "SELECT `{$pUrl}` FROM `{$photosTable}` WHERE `{$pFK}` = p.`{$colId}` ORDER BY {$orderSql} LIMIT 1";
    }
  }
} catch (Throwable $__){ /* ignore photo table detection errors */ }

// SELECT 구성 (테이블 별칭 p 사용)
$select = ["p.`{$colId}` AS id"];
if ($colName)   $select[] = "p.`{$colName}` AS title"; else $select[] = "'' AS title";
if ($colSci)    $select[] = "p.`{$colSci}` AS subtitle"; else $select[] = "'' AS subtitle";
if ($photoExpr) {
  // 우선순위: thumb_url > plant_photos
  // thumb_url이 빈 문자열('')일 경우 NULL로 처리하여 COALESCE가 다음 항목(photoExpr)을 보도록 함
  $fallbackImg = $colImg ? ("NULLIF(p.`{$colImg}`, '')") : "NULL";
  $select[] = "COALESCE({$fallbackImg}, ({$photoExpr}), '') AS image_url";
} else {
  if ($colImg)  $select[] = "p.`{$colImg}` AS image_url"; else $select[] = "'' AS image_url";
}
if ($colDesc)   $select[] = "p.`{$colDesc}` AS description"; else $select[] = "'' AS description";
if ($colCreated)$select[] = "p.`{$colCreated}` AS created_at"; else $select[] = "NULL AS created_at";

$order = $colCreated ? "p.`{$colCreated}` DESC" : "p.`{$colId}` DESC";

try {
  $sql = "SELECT ".implode(',', $select)." FROM `{$table}` p ORDER BY {$order} LIMIT {$size}";
  $st = $pdo->prepare($sql);
  $st->execute();
  $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
  echo json_encode(['success'=>true,'items'=>$rows], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}

