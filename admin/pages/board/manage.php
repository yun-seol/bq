<?php
/**
 * Board Posts Management
 * URL: ?page=board/manage&table={table_name}
 * - 좌측 사이드바의 "게시물 관리" 하위 메뉴에서 유입
 * - 상단 KPI 카드(오늘/최근7일/전체) + 게시글 목록
 */

include __DIR__ . '/../../includes/header.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/config.php';

$tableParam = isset($_GET['table']) ? trim((string)$_GET['table']) : '';
$tableParam = preg_replace('/[^a-zA-Z0-9_]/', '', $tableParam);

// DB 연결
try { $pdo = Database::getInstance()->getConnection(); }
catch (Exception $e) {
  echo '<div class="bg-white shadow rounded-lg p-6 text-red-600">DB 연결 실패</div>';
  include __DIR__ . '/../../includes/footer.php';
  exit;
}

// 보드 설정 확인
$cfgTbl = (defined('BOARD_PREFIX') ? BOARD_PREFIX : (defined('DB_PREFIX') ? DB_PREFIX : '')) . 'board_config';
$board = null;
if ($tableParam !== '') {
  $st = $pdo->prepare("SELECT * FROM `{$cfgTbl}` WHERE table_name = ? AND is_active = 1");
  $st->execute([$tableParam]);
  $board = $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

// 전체 게시판 요약 정보 (카드용)
$boardSummary = [];
try {
  $boardsStmt = $pdo->query("SELECT id, name, table_name, description FROM `{$cfgTbl}` WHERE is_active = 1 ORDER BY sort_order ASC, id ASC");
  $boards = $boardsStmt ? $boardsStmt->fetchAll(PDO::FETCH_ASSOC) : [];
  foreach ($boards as $item) {
    $tbl = (defined('BOARD_PREFIX') ? BOARD_PREFIX : '') . $item['table_name'] . '_board';
    $count = 0;
    $recent = '-';
    try {
      $count = (int)$pdo->query("SELECT COUNT(*) FROM `{$tbl}`")->fetchColumn();
      $recentStmt = $pdo->query("SELECT MAX(created_at) AS recent FROM `{$tbl}`");
      $recentRow = $recentStmt ? $recentStmt->fetch(PDO::FETCH_ASSOC) : null;
      if ($recentRow && !empty($recentRow['recent'])) {
        $recent = substr((string)$recentRow['recent'], 0, 16);
      }
    } catch (Throwable $e) {
      // 테이블이 없거나 조회 실패 시 0 처리
      $count = 0;
      $recent = '-';
    }

    $boardSummary[] = [
      'id' => $item['id'],
      'name' => $item['name'],
      'table_name' => $item['table_name'],
      'description' => $item['description'] ?? '',
      'count' => $count,
      'recent' => $recent,
      'is_current' => ($tableParam !== '' && $tableParam === $item['table_name'])
    ];
  }
} catch (Throwable $e) {
  $boardSummary = [];
}

if (!$board) {
  echo '<div class="bg-white shadow rounded-lg p-6 max-w-3xl">'
     . '<h2 class="text-xl font-semibold mb-2">게시물 관리</h2>'
     . '<p class="text-gray-600">좌측 메뉴에서 게시판을 선택하거나, 먼저 게시판을 생성하세요.</p>'
     . '<div class="mt-4"><a class="text-indigo-600 hover:text-indigo-800 underline" href="?page=board/list">게시판 관리로 이동</a></div>'
     . '</div>';
  include __DIR__ . '/../../includes/footer.php';
  exit;
}

$base = (defined('BOARD_PREFIX') ? BOARD_PREFIX : '') . $board['table_name'] . '_';
$tblBoard = $base . 'board';

// KPI 집계
$today = date('Y-m-d');
$todayCnt = (int)$pdo->query("SELECT COUNT(*) FROM `{$tblBoard}` WHERE DATE(created_at) = '".$today."'")->fetchColumn();
$recent7Cnt = (int)$pdo->query("SELECT COUNT(*) FROM `{$tblBoard}` WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)")->fetchColumn();
$totalCnt = (int)$pdo->query("SELECT COUNT(*) FROM `{$tblBoard}`")->fetchColumn();

// 목록 페이징
$page = max(1, (int)($_GET['p'] ?? 1));
$per = 10;
$offset = ($page - 1) * $per;
$total = $totalCnt;
$stList = $pdo->query("SELECT id, subject, name, view_count, status, created_at FROM `{$tblBoard}` ORDER BY id DESC LIMIT {$per} OFFSET {$offset}");
$rows = $stList ? $stList->fetchAll(PDO::FETCH_ASSOC) : [];
$last = max(1, (int)ceil($total / $per));
?>

<div class="bg-white shadow rounded-lg p-6">
  <?php if (!empty($boardSummary)): ?>
  <section class="mb-8">
    <div class="flex items-start justify-between mb-4">
      <div>
        <h3 class="text-lg font-semibold text-gray-900">게시판별 게시글 현황</h3>
        <p class="text-sm text-gray-500 mt-1">활성화된 게시판의 등록 건수와 최신 업데이트 시간을 한눈에 확인하세요.</p>
      </div>
      <a href="?page=board/list" class="inline-flex items-center gap-2 px-3 py-2 rounded-md border border-gray-200 text-xs text-gray-600 hover:bg-gray-50"><i class="fas fa-cog"></i> 게시판 설정</a>
    </div>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
      <?php foreach ($boardSummary as $summary): ?>
        <article class="rounded-xl border <?php echo $summary['is_current'] ? 'border-indigo-300 bg-indigo-50/50' : 'border-gray-100 bg-gray-50/70'; ?> p-4 shadow-sm">
          <div class="flex items-start justify-between">
            <div>
              <h4 class="text-sm font-semibold text-gray-900"><?php echo htmlspecialchars($summary['name'] ?? '', ENT_QUOTES); ?></h4>
              <p class="text-xs text-gray-400 mt-1"><?php echo htmlspecialchars($summary['table_name'] ?? '', ENT_QUOTES); ?></p>
            </div>
            <span class="inline-flex items-center justify-center h-8 w-8 rounded-full <?php echo $summary['is_current'] ? 'bg-indigo-100 text-indigo-600' : 'bg-white text-gray-400'; ?>">
              <i class="fas fa-clipboard-list"></i>
            </span>
          </div>
          <p class="mt-4 text-3xl font-bold text-gray-900"><?php echo number_format($summary['count']); ?></p>
          <p class="text-xs text-gray-500 mt-1">등록된 게시글 수</p>
          <div class="mt-4 flex items-center justify-between text-xs text-gray-500">
            <span class="inline-flex items-center gap-1"><i class="fas fa-clock"></i> <?php echo htmlspecialchars($summary['recent'], ENT_QUOTES); ?></span>
            <a href="?page=board/manage&amp;table=<?php echo urlencode($summary['table_name']); ?>" class="inline-flex items-center gap-1 text-indigo-600 hover:text-indigo-700"><i class="fas fa-arrow-right"></i> 이동</a>
          </div>
          <?php if (!empty($summary['description'])): ?>
            <p class="mt-3 text-xs text-gray-500 leading-relaxed"><?php echo htmlspecialchars($summary['description'], ENT_QUOTES); ?></p>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <div class="flex items-center justify-between mb-6">
    <div>
      <h2 class="text-xl font-semibold text-gray-900">게시물 관리</h2>
      <p class="text-sm text-gray-500 mt-1">게시판: <span class="font-medium text-gray-800"><?php echo htmlspecialchars($board['name'], ENT_QUOTES); ?></span> (<?php echo htmlspecialchars($board['table_name'], ENT_QUOTES); ?>)</p>
    </div>
    <div class="space-x-3">
      <a href="?page=board/post_write&amp;table=<?php echo urlencode($board['table_name']); ?>" class="inline-flex items-center px-3 py-2 rounded-md bg-indigo-600 text-white text-sm hover:bg-indigo-700"><i class="fas fa-plus mr-2"></i>글작성</a>
      <a href="?page=board/list" class="text-sm text-gray-600 hover:text-gray-900"><i class="fas fa-cog mr-1"></i>게시판 설정</a>
    </div>
  </div>

  <!-- KPI Cards -->
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-indigo-50 border border-indigo-100 rounded-lg p-4">
      <div class="text-sm text-indigo-700">오늘 등록</div>
      <div class="text-2xl font-bold text-indigo-900 mt-1"><?php echo number_format($todayCnt); ?></div>
    </div>
    <div class="bg-green-50 border border-green-100 rounded-lg p-4">
      <div class="text-sm text-green-700">최근 7일</div>
      <div class="text-2xl font-bold text-green-900 mt-1"><?php echo number_format($recent7Cnt); ?></div>
    </div>
    <div class="bg-gray-50 border border-gray-200 rounded-lg p-4">
      <div class="text-sm text-gray-700">전체 게시물</div>
      <div class="text-2xl font-bold text-gray-900 mt-1"><?php echo number_format($totalCnt); ?></div>
    </div>
  </div>

  <!-- List -->
  <div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200">
      <thead class="bg-gray-50">
        <tr>
          <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
          <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">제목</th>
          <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">작성자</th>
          <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">조회</th>
          <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">상태</th>
          <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">등록일</th>
        </tr>
      </thead>
      <tbody class="bg-white divide-y divide-gray-200">
        <?php if (!$rows): ?>
          <tr><td colspan="6" class="px-6 py-6 text-center text-gray-500">게시글이 없습니다.</td></tr>
        <?php else: foreach ($rows as $r): ?>
          <tr class="hover:bg-gray-50">
            <td class="px-6 py-4 text-sm text-gray-500"><?php echo (int)$r['id']; ?></td>
            <td class="px-6 py-4 text-sm text-gray-900">
              <a class="text-indigo-700 hover:text-indigo-900 underline" href="?page=board/view&amp;table=<?php echo urlencode($board['table_name']); ?>&amp;id=<?php echo (int)$r['id']; ?>">
                <?php echo htmlspecialchars($r['subject'] ?? '', ENT_QUOTES); ?>
              </a>
            </td>
            <td class="px-6 py-4 text-sm text-gray-500"><?php echo htmlspecialchars($r['name'] ?? '', ENT_QUOTES); ?></td>
            <td class="px-6 py-4 text-sm text-gray-500"><?php echo number_format((int)$r['view_count']); ?></td>
            <td class="px-6 py-4">
              <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo ($r['status']==='published')?'bg-green-100 text-green-800':'bg-gray-100 text-gray-800'; ?>"><?php echo htmlspecialchars($r['status']); ?></span>
            </td>
            <td class="px-6 py-4 text-sm text-gray-500"><?php echo htmlspecialchars($r['created_at']); ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

  <!-- Pagination -->
  <div class="mt-4 flex items-center justify-between">
    <div class="text-sm text-gray-600">총 <span class="font-medium"><?php echo number_format($total); ?></span>개</div>
    <div class="flex items-center space-x-2">
      <?php if ($page > 1): ?>
        <a class="px-3 py-2 border rounded-md text-sm bg-white hover:bg-gray-50" href="?page=board/manage&amp;table=<?php echo urlencode($board['table_name']); ?>&amp;p=<?php echo $page-1; ?>">이전</a>
      <?php else: ?>
        <span class="px-3 py-2 border rounded-md text-sm bg-gray-100 text-gray-400">이전</span>
      <?php endif; ?>
      <span class="px-3 py-2 text-sm"><?php echo $page; ?> / <?php echo $last; ?></span>
      <?php if ($page < $last): ?>
        <a class="px-3 py-2 border rounded-md text-sm bg-white hover:bg-gray-50" href="?page=board/manage&amp;table=<?php echo urlencode($board['table_name']); ?>&amp;p=<?php echo $page+1; ?>">다음</a>
      <?php else: ?>
        <span class="px-3 py-2 border rounded-md text-sm bg-gray-100 text-gray-400">다음</span>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
