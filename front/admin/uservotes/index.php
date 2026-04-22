<?php
// Admin Uservote Monthly Report
require_once __DIR__ . '/../../config/Database.php';
require_once __DIR__ . '/../../includes/config.php';

$pdo = Database::getInstance()->getConnection();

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

// CSV export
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

$page_title = '사용자 평가 월별 집계';
$body_class = 'is-subpage';
include __DIR__ . '/../../includes/header.php';
?>

<style>
.admin-report { max-width: 1200px; margin: 100px auto 40px; background:#fff; border:1px solid #e5e7eb; border-radius: 14px; box-shadow: 0 8px 24px rgba(0,0,0,.06); }
.admin-report__hd { padding: 16px 18px; border-bottom:1px solid #e5e7eb; display:flex; align-items:center; justify-content:space-between; gap:12px; }
.admin-report__title { margin:0; font-size: 22px; font-weight: 800; }
.admin-report__actions { display:flex; gap:8px; }
.admin-report__body { padding: 16px 18px; }
.admin-report__filters { display:flex; gap:8px; flex-wrap:wrap; margin-bottom: 12px; }
.admin-report__filters input, .admin-report__filters select { height: 38px; padding: 0 10px; border:1px solid #d1d5db; border-radius: 8px; }
.admin-report__filters button { height: 38px; padding: 0 12px; border:1px solid #111827; background:#111827; color:#fff; border-radius:8px; cursor:pointer; }
.admin-report__table { width:100%; border-collapse: separate; border-spacing:0; }
.admin-report__table th { position: sticky; top: 0; background:#2c5530; color:#fff; text-align:left; padding: 12px 12px; }
.admin-report__table td { border-bottom:1px solid #eef2f7; padding: 12px 12px; }
.admin-report__summary { margin-top: 8px; color:#374151; }

@media print {
  .header, .footer, .admin-report__filters, .admin-report__actions { display: none !important; }
  .admin-report { box-shadow: none !important; border:0 !important; margin: 0 !important; }
}
</style>

<div class="admin-report">
  <div class="admin-report__hd">
    <h1 class="admin-report__title">사용자 평가 월별 집계</h1>
    <div class="admin-report__actions">
      <a class="btn-print" href="#" onclick="window.print(); return false;" style="display:inline-block;padding:8px 12px;border:1px solid #e5e7eb;border-radius:8px;background:#fff;color:#111827;text-decoration:none">PDF로 저장</a>
      <a class="btn-csv" href="?<?php echo http_build_query(array_merge($_GET, ['export'=>'csv'])); ?>" style="display:inline-block;padding:8px 12px;border:1px solid #e5e7eb;border-radius:8px;background:#fff;color:#111827;text-decoration:none">CSV 다운로드</a>
    </div>
  </div>
  <div class="admin-report__body">
    <form class="admin-report__filters" method="get" action="">
      <label>페이지 경로
        <input type="text" name="page_path" value="<?php echo htmlspecialchars($page_path, ENT_QUOTES, 'UTF-8'); ?>" placeholder="예) /intro/about">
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

<?php include __DIR__ . '/../../includes/footer.php'; ?>
