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
} else if ($t === 'announcement') {
  $table = 'botanical_announcement_board';
} else {
  // default: news
  $table = 'botanical_notice_board';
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

  // inline 컬럼에서 이미지/첨부 파일 후보 수집
  $imagesInline = [];
  $attachmentsInline = [];
  foreach ($cols as $c) {
    $val = isset($row[$c]) ? trim((string)$row[$c]) : '';
    if ($val === '') continue;
    // 이미지 후보 규칙
    if (preg_match('/^(image|img|thumb|thumbnail|banner|photo|pic)[_0-9]*$/i', $c)) {
      $imagesInline[] = [ 'url' => $val, 'name' => basename(parse_url($val, PHP_URL_PATH) ?: $val) ];
      continue;
    }
    // 파일 후보 규칙
    if (preg_match('/^(file|attach|attachment|upload|download)[_0-9]*$/i', $c)) {
      $attachmentsInline[] = [ 'url' => $val, 'name' => basename(parse_url($val, PHP_URL_PATH) ?: $val) ];
      continue;
    }
    // URL/경로 컬럼 일반 처리
    if (preg_match('/(_url|_path)$/i', $c)) {
      $isImg = (bool)preg_match('/\.(jpg|jpeg|png|gif|webp|avif|bmp|svg)(\?.*)?$/i', $val);
      if ($isImg) {
        $imagesInline[] = [ 'url' => $val, 'name' => basename(parse_url($val, PHP_URL_PATH) ?: $val) ];
      } else {
        $attachmentsInline[] = [ 'url' => $val, 'name' => basename(parse_url($val, PHP_URL_PATH) ?: $val) ];
      }
    }
  }

  // 연관 테이블에서 첨부 탐색 (*_files, *_attachments, *_images 등)
  $relImages = [];
  $relFiles = [];
  try {
    $base = preg_replace('/_board$/i', '', $table);
    $candidates = array_values(array_unique(array_filter([
      $table . '_files',
      $table . '_attachments',
      $table . '_images',
      $base ? $base . '_files' : '',
      $base ? $base . '_attachments' : '',
      $base ? $base . '_images' : '',
      // fallback candidates
      'botanical_notice_files',
      'botanical_notice_images',
      'botanical_announcement_files',
      'botanical_announcement_images'
    ])));

    $tblCheck = $pdo->prepare("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
    foreach ($candidates as $cand) {
      $tblCheck->execute([$cand]);
      if ((int)$tblCheck->fetchColumn() === 0) continue;

      // cand 컬럼 감지
      $cColStmt = $pdo->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
      $cColStmt->execute([$cand]);
      $cCols = array_map(function($r){ return strtolower($r['COLUMN_NAME']); }, $cColStmt->fetchAll(PDO::FETCH_ASSOC) ?: []);
      $cHas = function($names) use ($cCols){ foreach ((array)$names as $n){ if (in_array(strtolower($n), $cCols, true)) return $n; } return null; };

      $fk = $cHas(['post_id','notice_id','board_id','article_id','parent_id','ref_id','pid','nid']) ?: null;
      $colUrl = $cHas(['file_url','url','file_path','path','stored_path']);
      $colName = $cHas(['original_name','orig_name','file_name','name','title']);
      $colSize = $cHas(['file_size','size']);
      $colMime = $cHas(['mime_type','mimetype','mime']);
      $colIsImg = $cHas(['is_image','image','is_img']);
      $colSort = $cHas(['sort_order','sort','ord','rank','position']);
      $colId2 = $cHas(['id']) ?: 'id';

      if (!$fk || !$colUrl) continue;
      $sel = ["`{$colId2}` AS id", "`{$colUrl}` AS file_url"];
      if ($colName) $sel[] = "`{$colName}` AS file_name"; else $sel[] = "'' AS file_name";
      if ($colSize) $sel[] = "`{$colSize}` AS file_size"; else $sel[] = "NULL AS file_size";
      if ($colMime) $sel[] = "`{$colMime}` AS mime_type"; else $sel[] = "'' AS mime_type";
      if ($colIsImg) $sel[] = "`{$colIsImg}` AS is_image"; else $sel[] = "NULL AS is_image";

      $orderBy = $colSort ? "ORDER BY `{$colSort}` ASC, `{$colId2}` ASC" : "ORDER BY `{$colId2}` ASC";
      $q = $pdo->prepare("SELECT ".implode(',', $sel)." FROM `{$cand}` WHERE `{$fk}` = ? {$orderBy} LIMIT 200");
      $q->execute([(int)$row['id']]);
      $files = $q->fetchAll(PDO::FETCH_ASSOC) ?: [];
      foreach ($files as $f) {
        $url = trim((string)($f['file_url'] ?? ''));
        if ($url === '') continue;
        $name = trim((string)($f['file_name'] ?? ''));
        $mime = trim((string)($f['mime_type'] ?? ''));
        $size = isset($f['file_size']) ? (int)$f['file_size'] : null;
        $isImg = isset($f['is_image']) ? (int)$f['is_image'] == 1 : null;
        // *_images 테이블은 기본적으로 이미지로 간주
        if ($isImg === null && preg_match('/_images$/i', $cand)) { $isImg = true; }
        if ($isImg === null) {
          if ($mime !== '') $isImg = stripos($mime, 'image/') === 0;
          else $isImg = (bool)preg_match('/\.(jpg|jpeg|png|gif|webp|avif|bmp|svg)(\?.*)?$/i', $url);
        }
        $item = [
          'url' => $url,
          'name' => $name !== '' ? $name : (basename(parse_url($url, PHP_URL_PATH) ?: $url)),
          'size' => $size,
          'mime' => $mime
        ];
        if ($isImg) $relImages[] = $item; else $relFiles[] = $item;
      }
    }
  } catch (Throwable $__) { /* ignore attachment failures */ }

  // 중복 제거 (url 기준)
  $uniqByUrl = function($arr){
    $seen = [];$res=[];foreach ($arr as $it){ $u = $it['url']; if ($u==='' || isset($seen[$u])) continue; $seen[$u]=1; $res[]=$it; } return $res;
  };
  $images = $uniqByUrl(array_merge($imagesInline, $relImages));
  $attachments = $uniqByUrl(array_merge($attachmentsInline, $relFiles));

  echo json_encode(['success'=>true,'data'=>[
    'id'=>(int)$row['id'],
    'title'=>$row['title'],
    'username'=>$row['username'] ?? '관리자',
    'content'=>$row['content'] ?? '',
    'views'=>(int)($row['view_count'] ?? 0),
    'is_notice'=>(int)($row['is_notice'] ?? 0) === 1,
    'created_at'=>$row['created_at'] ?? null,
    'updated_at'=>$row['updated_at'] ?? null,
    'images'=>$images,
    'attachments'=>$attachments,
  ]], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}
