<?php
/**
 * Admin Uservote Monthly Report
 * 사용자 평가 월별 집계
 */
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../config/Auth.php';

// 인증 확인
$db = Database::getInstance();
$auth = new Auth($db);
if (!$auth->isLoggedIn()) {
    header('Location: /admin/login.php');
    exit;
}

$pdo = Database::getInstance()->getConnection();

// 메뉴 데이터 가져오기
$menus = [];
try {
    $menuStmt = $pdo->query("SELECT mn_id, mn_code, mn_name, mn_url, mn_parent, mn_level FROM " . DB_PREFIX . "menus WHERE mn_visible = 1 ORDER BY mn_level ASC, mn_order_num ASC");
    $menus = $menuStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {
    error_log("Menu query error: " . $e->getMessage());
    $menus = [];
}

// 1차 메뉴와 2차 메뉴 분리
$menu1st = [];
$menu2nd = [];
foreach ($menus as $menu) {
    $parent = trim($menu['mn_parent'] ?? '');
    if ($menu['mn_level'] == 1 || ($menu['mn_level'] == 1 && $parent === '')) {
        $menu1st[] = $menu;
    } elseif ($menu['mn_level'] == 2 && $parent !== '') {
        $menu2nd[] = $menu;
    }
}

// 디버깅: 메뉴 데이터 확인
if (isset($_GET['debug']) && $_GET['debug'] == '1') {
    echo "<!-- DEBUG: Total menus: " . count($menus) . " -->\n";
    echo "<!-- DEBUG: 1st level menus: " . count($menu1st) . " -->\n";
    echo "<!-- DEBUG: 2nd level menus: " . count($menu2nd) . " -->\n";
}

// Ensure table exists (safety)
$pdo->exec("CREATE TABLE IF NOT EXISTS " . DB_PREFIX . "uservotes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  page_path VARCHAR(255) NOT NULL,
  page_title VARCHAR(255) NULL,
  rating TINYINT NOT NULL,
  comment TEXT NULL,
  ip VARCHAR(45) NULL,
  ua VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_page_path (page_path),
  INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Input
$page_path = isset($_GET['page_path']) ? trim((string)$_GET['page_path']) : '';
$months = isset($_GET['months']) ? max(1, min(36, (int)$_GET['months'])) : 12;
$export = isset($_GET['export']) ? strtolower((string)$_GET['export']) : '';

// Queries
if ($page_path !== '') {
  $stmt = $pdo->prepare(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS cnt, ROUND(AVG(rating),2) AS avg_rating
     FROM " . DB_PREFIX . "uservotes
     WHERE page_path = ?
     GROUP BY ym
     ORDER BY ym DESC
     LIMIT $months"
  );
  $stmt->execute([$page_path]);
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

  $sumStmt = $pdo->prepare("SELECT COUNT(*) AS total_cnt, ROUND(AVG(rating),2) AS avg_rating FROM " . DB_PREFIX . "uservotes WHERE page_path = ?");
  $sumStmt->execute([$page_path]);
  $summary = $sumStmt->fetch(PDO::FETCH_ASSOC) ?: ['total_cnt'=>0,'avg_rating'=>null];
} else {
  $stmt = $pdo->query(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS cnt, ROUND(AVG(rating),2) AS avg_rating
     FROM " . DB_PREFIX . "uservotes
     GROUP BY ym
     ORDER BY ym DESC
     LIMIT $months"
  );
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

  $sumStmt = $pdo->query("SELECT COUNT(*) AS total_cnt, ROUND(AVG(rating),2) AS avg_rating FROM " . DB_PREFIX . "uservotes");
  $summary = $sumStmt->fetch(PDO::FETCH_ASSOC) ?: ['total_cnt'=>0,'avg_rating'=>null];
}

// CSV export (before rendering header)
if ($export === 'csv') {
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="uservotes_monthly.csv"');
  $out = fopen('php://output', 'w');
  fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM for Excel utf-8
  fputcsv($out, ['연월','집계건수','평균평점']);
  foreach ($rows as $r) {
    fputcsv($out, [$r['ym'], (int)$r['cnt'], (string)$r['avg_rating']]);
  }
  fclose($out);
  exit;
}

$pageTitle = '사용자 평가 월별 집계';
$currentPage = 'uservotes';
require_once __DIR__ . '/../../includes/header.php';
?>

<style>
.admin-report { 
    max-width: 1200px; 
    margin: 20px auto 40px; 
    background: #fff; 
    border: 1px solid #e5e7eb; 
    border-radius: 8px; 
    box-shadow: 0 1px 3px rgba(0,0,0,.1); 
}
.admin-report__hd { 
    padding: 20px 24px; 
    border-bottom: 1px solid #e5e7eb; 
    display: flex; 
    align-items: center; 
    justify-content: space-between; 
    gap: 12px; 
}
.admin-report__title { 
    margin: 0; 
    font-size: 24px; 
    font-weight: 700; 
    color: #111827;
}
.admin-report__actions { 
    display: flex; 
    gap: 8px; 
}
.admin-report__body { 
    padding: 24px; 
}
.admin-report__filters { 
    display: flex; 
    gap: 12px; 
    flex-wrap: wrap; 
    margin-bottom: 20px; 
    padding: 16px;
    background: #f9fafb;
    border-radius: 8px;
}
.admin-report__filters label {
    display: flex;
    flex-direction: column;
    gap: 4px;
    font-size: 14px;
    font-weight: 500;
    color: #374151;
}
.admin-report__filters input, 
.admin-report__filters select { 
    height: 38px; 
    padding: 0 12px; 
    border: 1px solid #d1d5db; 
    border-radius: 6px;
    font-size: 14px;
}
.admin-report__filters button { 
    height: 38px; 
    padding: 0 16px; 
    border: none;
    background: #4f46e5; 
    color: #fff; 
    border-radius: 6px; 
    cursor: pointer;
    font-weight: 500;
    align-self: flex-end;
}
.admin-report__filters button:hover {
    background: #4338ca;
}
.admin-report__table { 
    width: 100%; 
    border-collapse: separate; 
    border-spacing: 0; 
}
.admin-report__table th { 
    background: #f9fafb; 
    color: #111827; 
    text-align: left; 
    padding: 12px 16px;
    font-weight: 600;
    border-bottom: 2px solid #e5e7eb;
}
.admin-report__table td { 
    border-bottom: 1px solid #f3f4f6; 
    padding: 12px 16px; 
}
.admin-report__table tbody tr:hover {
    background: #f9fafb;
}
.admin-report__summary { 
    margin-bottom: 16px; 
    padding: 12px 16px;
    background: #f0fdf4;
    border-left: 4px solid #22c55e;
    border-radius: 6px;
    color: #166534;
    font-size: 14px;
}
.admin-report__summary strong {
    color: #15803d;
}
.btn-print, .btn-csv {
    display: inline-block;
    padding: 8px 16px;
    border: 1px solid #d1d5db;
    border-radius: 6px;
    background: #fff;
    color: #374151;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
}
.btn-print:hover, .btn-csv:hover {
    background: #f9fafb;
}

@media print {
  .sidebar, .admin-report__filters, .admin-report__actions { display: none !important; }
  .admin-report { box-shadow: none !important; border: 0 !important; margin: 0 !important; }
}
</style>

<div class="main-content">
  <div class="admin-report">
    <div class="admin-report__hd">
      <h1 class="admin-report__title">사용자 평가 월별 집계</h1>
      <div class="admin-report__actions">
        <a class="btn-print" href="#" onclick="window.print(); return false;">
          <i class="fas fa-file-pdf"></i> PDF로 저장
        </a>
        <a class="btn-csv" href="?<?php echo http_build_query(array_merge($_GET, ['page' => 'uservotes', 'export'=>'csv'])); ?>">
          <i class="fas fa-file-csv"></i> CSV 다운로드
        </a>
      </div>
    </div>
    <div class="admin-report__body">
      <form class="admin-report__filters" method="get" action="" id="filterForm">
        <input type="hidden" name="page" value="uservotes">
        
        <label>1차 메뉴
          <select name="menu1" id="menu1" onchange="updateMenu2()">
            <option value="">전체</option>
            <?php foreach ($menu1st as $m1): ?>
              <option value="<?php echo htmlspecialchars($m1['mn_code'], ENT_QUOTES, 'UTF-8'); ?>" 
                      data-url="<?php echo htmlspecialchars($m1['mn_url'], ENT_QUOTES, 'UTF-8'); ?>">
                <?php echo htmlspecialchars($m1['mn_name'], ENT_QUOTES, 'UTF-8'); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        
        <label>2차 메뉴
          <select name="menu2" id="menu2" onchange="updatePagePath()">
            <option value="">전체</option>
            <?php foreach ($menu2nd as $m2): ?>
              <option value="<?php echo htmlspecialchars($m2['mn_code'], ENT_QUOTES, 'UTF-8'); ?>" 
                      data-parent="<?php echo htmlspecialchars($m2['mn_parent'], ENT_QUOTES, 'UTF-8'); ?>"
                      data-url="<?php echo htmlspecialchars($m2['mn_url'], ENT_QUOTES, 'UTF-8'); ?>"
                      style="display:none;">
                <?php echo htmlspecialchars($m2['mn_name'], ENT_QUOTES, 'UTF-8'); ?>
              </option>
            <?php endforeach; ?>
          </select>
        </label>
        
        <label>페이지 경로
          <input type="text" name="page_path" id="page_path" value="<?php echo htmlspecialchars($page_path, ENT_QUOTES, 'UTF-8'); ?>" placeholder="예) /intro/about">
        </label>
        
        <label>개월수
          <select name="months">
            <?php foreach ([3,6,12,18,24,36] as $m): ?>
              <option value="<?php echo $m; ?>" <?php echo ($months==$m?'selected':''); ?>>최근 <?php echo $m; ?>개월</option>
            <?php endforeach; ?>
          </select>
        </label>
        
        <button type="submit">조회</button>
      </form>

      <div class="admin-report__summary">
        <strong>총 투표수:</strong> <?php echo (int)($summary['total_cnt'] ?? 0); ?>
        &nbsp; | &nbsp;
        <strong>평균 평점:</strong> <?php echo isset($summary['avg_rating']) ? (float)$summary['avg_rating'] : 0; ?>
        <?php if ($page_path !== ''): ?>
          &nbsp; | &nbsp;<strong>페이지:</strong> <code><?php echo htmlspecialchars($page_path, ENT_QUOTES, 'UTF-8'); ?></code>
        <?php endif; ?>
      </div>

      <div class="table-wrap" style="margin-top:12px;">
        <table class="admin-report__table">
          <thead>
            <tr><th>연월</th><th>집계 건수</th><th>평균 평점</th></tr>
          </thead>
          <tbody>
          <?php if (!$rows): ?>
            <tr><td colspan="3">데이터가 없습니다.</td></tr>
          <?php else: ?>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><?php echo htmlspecialchars($r['ym'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo (int)$r['cnt']; ?></td>
                <td><?php echo (float)$r['avg_rating']; ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<script>
// 1차 메뉴 선택 시 2차 메뉴 필터링
function updateMenu2() {
  const menu1 = document.getElementById('menu1');
  const menu2 = document.getElementById('menu2');
  const selectedMenu1 = menu1.value;
  
  // 모든 2차 메뉴 옵션 숨기기
  const options = menu2.querySelectorAll('option');
  options.forEach(opt => {
    if (opt.value === '') {
      opt.style.display = 'block';
    } else {
      const parent = opt.getAttribute('data-parent');
      if (selectedMenu1 === '' || parent === selectedMenu1) {
        opt.style.display = 'block';
      } else {
        opt.style.display = 'none';
      }
    }
  });
  
  // 2차 메뉴 초기화
  menu2.value = '';
  
  // 페이지 경로 업데이트
  updatePagePath();
}

// 메뉴 선택 시 페이지 경로 자동 입력
function updatePagePath() {
  const menu1 = document.getElementById('menu1');
  const menu2 = document.getElementById('menu2');
  const pagePath = document.getElementById('page_path');
  
  let url = '';
  
  if (menu2.value !== '') {
    // 2차 메뉴가 선택된 경우
    const selectedOption = menu2.options[menu2.selectedIndex];
    url = selectedOption.getAttribute('data-url') || '';
  } else if (menu1.value !== '') {
    // 1차 메뉴만 선택된 경우
    const selectedOption = menu1.options[menu1.selectedIndex];
    url = selectedOption.getAttribute('data-url') || '';
  }
  
  if (url) {
    pagePath.value = url;
  }
}

// 페이지 로드 시 초기화
document.addEventListener('DOMContentLoaded', function() {
  updateMenu2();
});
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
