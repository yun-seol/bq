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
} else if ($t === 'announcement') {
  $table = 'botanical_announcement_board';
} else {
  $table = 'botanical_notice_board';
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
      'is_notice' => (int)($r['is_notice'] ?? 0) === 1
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