<?php
// 페이지 히어로: 현재 1뎁스 코드(3자리)와 sub_code가 일치하는 이미지를 main_images에서 불러와 표시
// 레이아웃의 서브 히어로 자동 삽입을 방지하기 위해 전역 플래그를 설정합니다.

// 기본 전역 플래그: 히어로가 렌더되면 true로 설정
$GLOBALS['PAGE_HAS_HERO'] = $GLOBALS['PAGE_HAS_HERO'] ?? false;

// 안전한 의존성 로드
if (!defined('ROOT_PATH')) {
  $cfg = __DIR__ . '/config.php';
  if (is_file($cfg)) require_once $cfg;
}
if (!class_exists('Database')) {
  $dbFile = (defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__)) . '/admin/config/Database.php';
  if (is_file($dbFile)) require_once $dbFile;
}

// 서브페이지 식별: 이 파일이 include되면 서브페이지로 간주하여 body에 클래스 부여
?>
<script>(function(){try{document.body && document.body.classList.add('is-subpage');}catch(e){}})();</script>
<?php

// 3자리 코드 감지: 네비게이션 생성 시 설정된 전역값 활용. 없을 경우 '001' 폴백
$code3 = '';
if (!empty($GLOBALS['FIRST_DEPTH_CODE3']) && is_string($GLOBALS['FIRST_DEPTH_CODE3'])) {
  $code3 = substr(preg_replace('/[^0-9]/', '', (string)$GLOBALS['FIRST_DEPTH_CODE3']), 0, 3);
}
// When navigation hasn't populated FIRST_DEPTH_CODE3 (e.g. due to route changes removing /front),
// derive the 3-digit code from menus by matching current URL path.
if ($code3 === '') {
  try {
    if (class_exists('Database')) {
      $db = Database::getInstance();
      $pdo = $db->getConnection();
      $pathOnly = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
      $p = rtrim($pathOnly, '/');
      // 1) exact match first
      $st = $pdo->prepare("SELECT mn_code, mn_url FROM " . (defined('DB_PREFIX') ? DB_PREFIX : 'botanical_') . "menus WHERE mn_visible=1 AND mn_url = ? ORDER BY mn_level ASC LIMIT 1");
      $st->execute([$pathOnly]);
      $row = $st->fetch(PDO::FETCH_ASSOC) ?: null;
      // 2) fallback to best prefix match
      if (!$row) {
        $sqlAll = "SELECT mn_code, mn_url FROM " . (defined('DB_PREFIX') ? DB_PREFIX : 'botanical_') . "menus WHERE mn_visible=1";
        $all = $pdo->query($sqlAll)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $best = null; $bestLen = -1;
        foreach ($all as $r) {
          $url = trim((string)($r['mn_url'] ?? ''));
          if ($url === '') continue;
          $u = rtrim(parse_url($url, PHP_URL_PATH) ?: $url, '/');
          if ($u === '') continue;
          if ($p === $u || strpos($p, $u . '/') === 0) {
            $len = strlen($u);
            if ($len > $bestLen) { $best = $r; $bestLen = $len; }
          }
        }
        if ($best) { $row = $best; }
      }
      if ($row && isset($row['mn_code'])) {
        $digits = preg_replace('/[^0-9]/', '', (string)$row['mn_code']);
        if ($digits !== '') {
          $code3 = substr(str_pad($digits, 3, '0', STR_PAD_RIGHT), 0, 3);
          $GLOBALS['FIRST_DEPTH_CODE3'] = $code3; // cache for downstream usage
        }
      }
    }
  } catch (Throwable $__x) { /* ignore fallback errors */ }
}
if ($code3 === '') { $code3 = '001'; }

// 데이터 조회
$items = [];
try {
  if (class_exists('Database')) {
    $db = Database::getInstance();
    $prefix = defined('DB_PREFIX') ? DB_PREFIX : 'botanical_';
    $table = $prefix . 'main_images';
    $sql = "SELECT * FROM {$table} WHERE is_active = 1 AND sub_code = ? ORDER BY sort_order ASC, id DESC";
    $q = $db->query($sql, [$code3]);
    $items = $q ? ($q->results() ?: []) : [];
  }
} catch (Throwable $__e) { $items = []; }

if (!empty($items)):
  $first = $items[0];
  $title = isset($first->main_title) ? (string)$first->main_title : '';
  $subtitle = isset($first->sub_title) ? (string)$first->sub_title : '';
  $imageUrl = '';
  foreach (['image_url','image','file_url','url'] as $k) {
    if (!empty($first->$k)) { $imageUrl = (string)$first->$k; break; }
  }
  $bg = $imageUrl !== '' ? htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') : htmlspecialchars((function(){ return function_exists('url') ? url('/assets/images/sub-hero-default.jpg') : '/assets/images/sub-hero-default.jpg'; })(), ENT_QUOTES, 'UTF-8');
  $GLOBALS['PAGE_HAS_HERO'] = true;
?>

<section class="page-hero simple-hero" style="position:relative; overflow:hidden;">
  <div class="ph-bg" style="position:absolute; inset:0; background-image:url('<?php echo $bg; ?>'); background-size:cover; background-position:center; transform:scale(1.02);"></div>
  <div class="ph-overlay" style="position:absolute; inset:0; background:linear-gradient(180deg, rgba(0,0,0,0.35) 0%, rgba(0,0,0,0.35) 100%);"></div>
  <div class="ph-inner container" style="position:relative; z-index:2; height:500px; display:flex; align-items:center; padding:48px 0;">
    <div class="ph-titles" aria-label="페이지 헤더" style="color:#fff;">
        <div class="ph-title-line" data-anim="line-grow" style="height:1px; width:40px; background:#fff; margin:14px 0; transform-origin:left; transform:scaleX(0);"></div>
        <?php if ($subtitle !== '' && $subtitle !== $title): ?>
        <div class="ph-title-sub" data-anim="slide-up" style="font-size:22px; opacity:0; transform:translateY(20px);">
            <?php echo htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8'); ?>
        </div>
        <?php endif; ?>
        <div class="ph-title-main" data-anim="slide-up" style="font-size:60px; font-weight:700; line-height:75px; opacity:0; transform:translateY(20px);">
            <?php echo htmlspecialchars($title !== '' ? $title : (defined('SITE_NAME') ? SITE_NAME : ''), ENT_QUOTES, 'UTF-8'); ?>
        </div>
    </div>
  </div>
  <?php
    // 전역 서브 브레드크럼프: Home > 1depth > 2depth
    try {
      global $site_navigation;
      $firstTitle = '';
      $firstUrl = '/';
      $secondTitle = '';
      $secondUrl = '';
      $currPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
      $normalize = function($p){
        if ($p === null || $p === '') return '/';
        $path = parse_url($p, PHP_URL_PATH);
        if ($path === null || $path === false || $path === '') { $path = $p; }
        if ($path[0] !== '/') { $path = '/' . $path; }
        return rtrim($path, '/') . '/';
      };
      $currNorm = $normalize($currPath);
      if (is_array($site_navigation) && !empty($site_navigation)) {
        foreach ($site_navigation as $sec) {
          $secUrl = $sec['url'] ?? '/';
          $secNorm = $normalize($secUrl);
          $hasChildren = isset($sec['children']) && !empty($sec['children']);
          $isActive = ($currNorm === $secNorm) || ($hasChildren && strpos($currNorm, $secNorm) === 0);
          if ($isActive) {
            $firstTitle = (string)($sec['title'] ?? '');
            $firstUrl = (string)($sec['url'] ?? '/');
            if ($hasChildren) {
              $bestChild = null; $bestLen2 = -1;
              foreach ($sec['children'] as $child) {
                $childUrl = $child['url'] ?? '#';
                $childNorm = $normalize($childUrl);
                if ($currNorm === $childNorm || strpos($currNorm, $childNorm) === 0) {
                  $len = strlen($childNorm);
                  if ($len > $bestLen2) { $bestChild = $child; $bestLen2 = $len; }
                }
              }
              if ($bestChild) {
                $secondTitle = (string)($bestChild['title'] ?? '');
                $secondUrl = (string)($bestChild['url'] ?? '#');
              }
            }
            break;
          }
        }
      }
      if ($firstTitle === '') { $firstTitle = ($title !== '' ? $title : (defined('SITE_NAME') ? SITE_NAME : '메뉴')); }
      if ($secondTitle === '') { $secondTitle = ($subtitle !== '' ? $subtitle : ($title !== '' ? $title : '')); $secondUrl = $currPath; }
    } catch (Throwable $__e) { /* ignore breadcrumb errors */ }
  ?>
  <?php if (!empty($firstTitle) || !empty($secondTitle)): ?>
  <nav class="sub-breadcrumb" aria-label="Breadcrumb">
    <ol class="sub-breadcrumb__list">
      <li class="sub-breadcrumb__item">
        <a href="<?php echo function_exists('url') ? url('/') : '/'; ?>" class="sub-breadcrumb__link" aria-label="홈">
          <span class="icon-home" aria-hidden="true">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M3 11l9-7 9 7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
              <path d="M5 10.5V20a1 1 0 001 1h12a1 1 0 001-1v-9.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
          </span>
        </a>
      </li>
      <?php if (!empty($firstTitle)): ?>
      <li class="sub-breadcrumb__item has-caret">
        <a href="<?php echo htmlspecialchars(function_exists('url') ? url($firstUrl) : $firstUrl, ENT_QUOTES, 'UTF-8'); ?>" class="sub-breadcrumb__link"><?php echo htmlspecialchars($firstTitle, ENT_QUOTES, 'UTF-8'); ?></a>
        <span class="icon-caret" aria-hidden="true">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </span>
      </li>
      <?php endif; ?>
      <?php if (!empty($secondTitle)): ?>
      <li class="sub-breadcrumb__item has-caret is-current" aria-current="page">
        <span class="sub-breadcrumb__text"><?php echo htmlspecialchars($secondTitle, ENT_QUOTES, 'UTF-8'); ?></span>
        <span class="icon-caret" aria-hidden="true">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </span>
      </li>
      <?php endif; ?>
    </ol>
  </nav>
  <?php endif; ?>
  <style>
    @keyframes phSlideUp { 0% { opacity:0; transform:translateY(20px);} 100% { opacity:1; transform:translateY(0);} }
    @keyframes phLineGrow { 0% { transform:scaleX(0);} 100% { transform:scaleX(1);} }
    .page-hero .ph-titles.is-in [data-anim="slide-up"] { animation: phSlideUp 700ms ease forwards; }
    .page-hero .ph-titles.is-in [data-anim="line-grow"] { animation: phLineGrow 900ms cubic-bezier(.22,.8,.3,1) 120ms forwards; }
    .page-hero .ph-titles.is-in .ph-title-sub[data-anim="slide-up"] { animation-delay: 180ms; }
    @media (max-width: 768px) {
      .page-hero .ph-inner { min-height: 240px; }
      .page-hero .ph-title-main { font-size: 28px !important; }
      .page-hero .ph-title-sub { font-size: 15px !important; }
    }
  </style>
  <script>
    (function(){
      try {
        var titles = document.querySelector('.page-hero .ph-titles');
        if (!titles) return;
        var run = function(){ titles.classList.add('is-in'); };
        if ('IntersectionObserver' in window) {
          var io = new IntersectionObserver(function(es){ es.forEach(function(e){ if (e.isIntersecting) { run(); io.disconnect(); } }); }, { threshold: 0.3 });
          io.observe(titles);
        } else {
          if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function(){ setTimeout(run, 60); });
          else setTimeout(run, 60);
        }
      } catch(e) {}
    })();
  </script>
</section>

<?php endif; ?>
