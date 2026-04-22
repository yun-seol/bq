<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';

header('Content-Type: application/json; charset=utf-8');

try { $pdo = Database::getInstance()->getConnection(); } catch (Throwable $e) { http_response_code(500); echo json_encode(['success'=>false,'message'=>'DB  connection failed']); exit; }

// 실제 테이블 선택: ?t=news|announcement 또는 ?table=정확한 테이블명
$t = trim((string)($_GET['t'] ?? ''));
$tableParam = trim((string)($_GET['table'] ?? ''));
if ($tableParam !== '' && preg_match('/^[a-zA-Z0-9_]+$/', $tableParam)) {
  $table = $tableParam;
} else if ($t === 'gardening') {
  $table = 'botanical_gardening_board';
} else {
  $table = 'botanical_gardening_board';
}

// 테이블 존재 확인: 없으면 빈 목록 반환 (에러 대신)
try {
  $tblCheck = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
  $tblCheck->execute([$table]);
  if ((int)$tblCheck->fetchColumn() === 0) {
    echo json_encode(['success'=>true,'data'=>['items'=>[],'pagination'=>['total'=>0,'current_page'=>$page,'per_page'=>$perPage]]], JSON_UNESCAPED_UNICODE);
    exit;
  }
} catch (Throwable $e) {
  // 정보 스키마 접근 실패 시에도 안전 반환
  echo json_encode(['success'=>true,'data'=>['items'=>[],'pagination'=>['total'=>0,'current_page'=>$page,'per_page'=>$perPage]]], JSON_UNESCAPED_UNICODE);
  exit;
}

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = min(100, max(1, (int)($_GET['per_page'] ?? 10)));
$offset = ($page - 1) * $perPage;
$q = trim((string)($_GET['q'] ?? ''));
$searchType = $_GET['search_type'] ?? 'title'; // title|content|title_content|author
$tab = trim((string)($_GET['tab'] ?? 'all')); // 분류 탭(옵션, 현재 미사용)

try {
  // information_schema에서 실제 존재 컬럼 감지
  $colStmt = $pdo->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
  $colStmt->execute([$table]);
  $cols = array_map(function($r){ return strtolower($r['COLUMN_NAME']); }, $colStmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
  $has = function($names) use ($cols){ foreach ((array)$names as $n){ if (in_array(strtolower($n), $cols, true)) return $n; } return null; };

  // 컬럼 매핑
  $colId = $has(['id']) ?: 'id';
  $colTitle = $has(['title','subject']);
  $colUser = $has(['username','writer','author','name']);
  $colViews = $has(['view_count','views','hit','readcount']);
  $colIsNotice = $has(['is_notice','notice','pinned','is_top']);
  $colCreated = $has(['created_at','regdate','created','write_date','wr_datetime','writedate']);
  $colContent = $has(['content','body','message']);
  // 메인 테이블 내 이미지 칼럼 폴백 (이미지 테이블 없을 때 사용)
  $colImgMain = $has(['thumbnail','thumbnail_url','thumb_url','image_url','image','file_path','file_url','path']);

  // 대표 썸네일 서브쿼리 구성 (이미지 테이블 존재 시)
  $base = preg_replace('/_board$/','', $table);
  $imgTbl = $base . '_images';
  $tblExists = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
  $tblExists->execute([$imgTbl]);
  $imageTableExists = ((int)$tblExists->fetchColumn()) > 0;
  $thumbExpr = null;
  if ($imageTableExists) {
    try {
      $icolStmt = $pdo->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
      $icolStmt->execute([$imgTbl]);
      $icols = array_map(function($r){ return strtolower($r['COLUMN_NAME']); }, $icolStmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
      $ihas = function($names) use ($icols){ foreach ((array)$names as $n){ if (in_array(strtolower($n), $icols, true)) return $n; } return null; };
      $iPostId = $ihas(['post_id','board_id','content_id','pid','postid']);
      $iUrl = $ihas(['thumbnail_path','thumb_url','thumb','file_path','path','stored_path','image_url','image']);
      $iIsThumb = $ihas(['is_thumbnail','is_thumb','is_main','main','representative']);
      $iSort = $ihas(['sort_order','sort','ord','rank','position']);
      $iCreated = $ihas(['created_at','created','regdate','upload_date','writedate']);
      $iId = $ihas(['id','image_id','file_id']) ?: 'id';
      if ($iPostId && $iUrl) {
        $orderParts = [];
        if ($iIsThumb) $orderParts[] = "`{$iIsThumb}` DESC";
        if ($iSort) $orderParts[] = "`{$iSort}` ASC";
        if ($iCreated) $orderParts[] = "`{$iCreated}` DESC";
        $orderParts[] = "`{$iId}` ASC";
        $orderSql = implode(', ', $orderParts);
        $thumbExpr = "(SELECT `{$iUrl}` FROM `{$imgTbl}` i WHERE i.`{$iPostId}` = `{$colId}` ORDER BY {$orderSql} LIMIT 1)";
      }
    } catch (Throwable $ie) { $thumbExpr = null; }
  }
  // 댓글 테이블 존재 여부 (요구 명세: botanical_gardening_comment)
  $cmtTbl = $base . '_comment';
  $tblExists->execute([$cmtTbl]);
  $commentTableExists = ((int)$tblExists->fetchColumn()) > 0;
  // 파일 테이블 존재 여부 (요구 명세: botanical_gardening_files)
  $fileTbl = $base . '_files';
  $tblExists->execute([$fileTbl]);
  $filesTableExists = ((int)$tblExists->fetchColumn()) > 0;

  // 댓글/파일 FK 컬럼 동적 감지
  $cmtFk = null; $fileFk = null; $cmtIdCol = 'id'; $fileIdCol = 'id';
  if ($commentTableExists) {
    try {
      $cColsStmt = $pdo->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
      $cColsStmt->execute([$cmtTbl]);
      $ccols = array_map(function($r){ return strtolower($r['COLUMN_NAME']); }, $cColsStmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
      $cHas = function($names) use ($ccols){ foreach ((array)$names as $n){ if (in_array(strtolower($n), $ccols, true)) return $n; } return null; };
      $cmtFk = $cHas(['post_id','board_id','content_id','pid','postid']);
      $cmtIdCol = $cHas(['id','comment_id']) ?: 'id';
    } catch (Throwable $ie) { $cmtFk = null; }
  }
  if ($filesTableExists) {
    try {
      $fColsStmt = $pdo->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
      $fColsStmt->execute([$fileTbl]);
      $fcols = array_map(function($r){ return strtolower($r['COLUMN_NAME']); }, $fColsStmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
      $fHas = function($names) use ($fcols){ foreach ((array)$names as $n){ if (in_array(strtolower($n), $fcols, true)) return $n; } return null; };
      $fileFk = $fHas(['post_id','board_id','content_id','pid','postid']);
      $fileIdCol = $fHas(['id','file_id']) ?: 'id';
    } catch (Throwable $ie) { $fileFk = null; }
  }

  // 조건 구성
  $where = ' WHERE 1=1 ';
  $params = [];

  if ($tab !== '' && $tab !== 'all') {
    // 간단 구현: tab 값을 category_id로 가정하거나 type으로 사용한다면 여기 확장
    // 현재는 무시
  }

  if ($q !== '') {
    if ($searchType === 'content' && $colContent) {
      $where .= " AND (`{$colContent}` LIKE ?)";
      $params[] = "%{$q}%";
    } elseif ($searchType === 'title_content' && $colTitle && $colContent) {
      $where .= " AND (`{$colTitle}` LIKE ? OR `{$colContent}` LIKE ?)";
      $params[] = "%{$q}%";
      $params[] = "%{$q}%";
    } elseif ($searchType === 'author' && $colUser) {
      $where .= " AND (`{$colUser}` LIKE ?)";
      $params[] = "%{$q}%";
    } elseif ($colTitle) { // title
      $where .= " AND (`{$colTitle}` LIKE ?)";
      $params[] = "%{$q}%";
    }
  }

  // 총 개수
  $st = $pdo->prepare("SELECT COUNT(*) FROM `{$table}` {$where}");
  $st->execute($params);
  $total = (int)$st->fetchColumn();

  // 목록 조회: 공지 우선(해당 컬럼 있을 경우), 최신순(id 또는 created)
  $select = ["`{$colId}` AS id"];
  if ($colTitle) $select[] = "`{$colTitle}` AS title"; else $select[] = "'' AS title";
  if ($colUser)  $select[] = "`{$colUser}` AS username"; else $select[] = "'' AS username";
  if ($colViews) $select[] = "`{$colViews}` AS view_count"; else $select[] = "0 AS view_count";
  if ($colIsNotice) $select[] = "`{$colIsNotice}` AS is_notice"; else $select[] = "0 AS is_notice";
  if ($colCreated) $select[] = "`{$colCreated}` AS created_at"; else $select[] = "NULL AS created_at";
  if ($thumbExpr) { $select[] = $thumbExpr . ' AS thumb_url'; }
  else if ($colImgMain) { $select[] = "`{$colImgMain}` AS thumb_url"; }
  else { $select[] = "NULL AS thumb_url"; }
  if ($commentTableExists && $cmtFk) {
    $select[] = "(SELECT COUNT(*) FROM `{$cmtTbl}` c WHERE c.`{$cmtFk}` = `{$colId}`) AS comment_count";
  } else {
    $select[] = "0 AS comment_count";
  }
  if ($filesTableExists && $fileFk) {
    $select[] = "(SELECT COUNT(*) FROM `{$fileTbl}` f WHERE f.`{$fileFk}` = `{$colId}`) AS file_count";
  } else {
    $select[] = "0 AS file_count";
  }

  $order = [];
  if ($colIsNotice) $order[] = "`{$colIsNotice}` DESC";
  $order[] = $colCreated ? "`{$colCreated}` DESC" : "`{$colId}` DESC";

  $sql = "SELECT ".implode(',', $select)." FROM `{$table}` {$where} ORDER BY ".implode(',', $order)." LIMIT {$perPage} OFFSET {$offset}";
  $st = $pdo->prepare($sql);
  $st->execute($params);
  $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];

  // 포맷팅
  $items = array_map(function($r){
    return [
      'id' => (int)$r['id'],
      'no' => !empty($r['is_notice']) ? '공지' : (int)$r['id'],
      'title' => $r['title'] ?? '',
      'username' => $r['username'] ?? '관리자',
      'views' => (int)($r['view_count'] ?? 0),
      'created_at' => $r['created_at'] ?? null,
      'is_notice' => (int)($r['is_notice'] ?? 0) === 1,
      'thumb_url' => $r['thumb_url'] ?? null,
      'comment_count' => isset($r['comment_count']) ? (int)$r['comment_count'] : 0,
      'file_count' => isset($r['file_count']) ? (int)$r['file_count'] : 0,
    ];
  }, $rows);

  echo json_encode([
    'success'=>true,
    'data'=>[
      'items'=>$items,
      'pagination'=>[
        'total'=>$total,
        'current_page'=>$page,
        'per_page'=>$perPage
      ]
    ]
  ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}