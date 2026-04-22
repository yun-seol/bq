<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';
header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { http_response_code(500); echo json_encode(['success'=>false,'message'=>'DB 연결 실패']); exit; }

// 실제 테이블 선택: ?t=news|announcement 또는 ?table=정확한 테이블명
$t = trim((string)($_GET['t'] ?? ''));
$tableParam = trim((string)($_GET['table'] ?? ''));
if ($tableParam !== '' && preg_match('/^[a-zA-Z0-9_]+$/', $tableParam)) {
  $table = $tableParam;
} else if ($t === 'gardening') {
  $table = 'botanical_gardening_board';
} else {
  // default: gardening board
  $table = 'botanical_gardening_board';
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { http_response_code(400); echo json_encode(['success'=>false,'message'=>'id 필요']); exit; }

try {
  // 컬럼 감지
  $colStmt = $pdo->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
  $colStmt->execute([$table]);
  $cols = array_map(function($r){ return strtolower($r['COLUMN_NAME']); }, $colStmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
  $has = function($names) use ($cols){ foreach ((array)$names as $n){ if (in_array(strtolower($n), $cols, true)) return $n; } return null; };

  $colId = $has(['id']) ?: 'id';
  $colTitle = $has(['title','subject']);
  $colUser = $has(['username','writer','author','name']);
  $colViews = $has(['view_count','views','hit','readcount']);
  $colIsNotice = $has(['is_notice','notice','pinned','is_top']);
  $colCreated = $has(['created_at','regdate','created','write_date','wr_datetime','writedate']);
  $colUpdated = $has(['updated_at','modified','update_date']);
  $colContent = $has(['content','body','message']);

  $select = ["`{$colId}` AS id"];
  if ($colTitle) $select[] = "`{$colTitle}` AS title"; else $select[] = "'' AS title";
  if ($colUser)  $select[] = "`{$colUser}` AS username"; else $select[] = "'' AS username";
  if ($colContent) $select[] = "`{$colContent}` AS content"; else $select[] = "'' AS content";
  if ($colViews) $select[] = "`{$colViews}` AS view_count"; else $select[] = "0 AS view_count";
  if ($colIsNotice) $select[] = "`{$colIsNotice}` AS is_notice"; else $select[] = "0 AS is_notice";
  if ($colCreated) $select[] = "`{$colCreated}` AS created_at"; else $select[] = "NULL AS created_at";
  if ($colUpdated) $select[] = "`{$colUpdated}` AS updated_at"; else $select[] = "NULL AS updated_at";

  $sql = "SELECT ".implode(',', $select)." FROM `{$table}` WHERE `{$colId}` = ? LIMIT 1";
  $st = $pdo->prepare($sql);
  $st->execute([$id]);
  $row = $st->fetch(PDO::FETCH_ASSOC);
  if (!$row) { http_response_code(404); echo json_encode(['success'=>false,'message'=>'존재하지 않습니다.']); exit; }

  echo json_encode(['success'=>true,'data'=>[
    'id'=>(int)$row['id'],
    'title'=>$row['title'],
    'username'=>$row['username'] ?? '관리자',
    'content'=>$row['content'] ?? '',
    'views'=>(int)($row['view_count'] ?? 0),
    'is_notice'=>(int)($row['is_notice'] ?? 0) === 1,
    'created_at'=>$row['created_at'] ?? null,
    'updated_at'=>$row['updated_at'] ?? null,
  ]], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
