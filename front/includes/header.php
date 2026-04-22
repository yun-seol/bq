<?php
/**
 * 사이트 헤더 컴포넌트
 * HTML5 doctype, meta tags, CSS includes, responsive navigation header
 */

// config.php가 로드되지 않았다면 로드
if (!defined('SITE_NAME')) {
    require_once __DIR__ . '/config.php';
}

// 페이지별 커스텀 변수들
$page_title = $page_title ?? '';
$page_description = $page_description ?? '';
$page_keywords = $page_keywords ?? '';
$page_image = $page_image ?? '';
$body_class = $body_class ?? '';
$additional_css = $additional_css ?? [];

// CMS 의존 슬러그 감지 제거 (불필요 블록 삭제)
$current_page_slug = '';
$additional_js = $additional_js ?? [];

// 현재 페이지 ID 가져오기
$current_page_id = getCurrentPageId();

// body 클래스 설정
$body_classes = ['page-' . $current_page_id];
if (!empty($body_class)) {
    $body_classes[] = $body_class;
}
// 스크롤 효과 비활성화 플래그 처리
$disable_scroll_effects = $disable_scroll_effects ?? false;
if ($disable_scroll_effects) {
    $body_classes[] = 'no-scroll-script';
}
?>
<!DOCTYPE html>
<html lang="ko">
  <head>
    <title>환호공원 식물원</title>
    <meta charset="utf-8">
    <meta name="keywords" content="">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="format-detection" content="telephone=no">
    <link rel="shortcut icon" href="/assets/images/favicons/favicon.ico" type="image/x-icon">
    <link rel="apple-touch-icon" href="/assets/images/favicons/apple-touch-icon.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/assets/images/favicons/apple-touch-icon-180x180.png">
    <link rel="icon" type="image/png" sizes="192x192" href="/assets/images/favicons/android-chrome-192x192.png">
    <link rel="icon" type="image/png" sizes="96x96" href="/assets/images/favicons/android-chrome-96x96.png">
    <link rel="icon" type="image/png" sizes="32x32" href="/assets/images/favicons/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/assets/images/favicons/favicon-16x16.png">
    <link rel="manifest" href="/assets/images/favicons/manifest.json">
    <link rel="yandex-tableau-widget" href="/assets/images/favicons/yandex-browser-manifest.json">
    <meta name="msapplication-TileColor" content="#ffffff">
    <meta name="msapplication-TileImage" content="/assets/images/favicons/mstile-144x144.png">
    <meta name="msapplication-config" content="/assets/images/favicons/browserconfig.xml">
    <meta name="theme-color" content="#ffffff">
    <!-- Pretendard Webfont -->
    <link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard/dist/web/static/pretendard.css">
    <link rel="stylesheet" href="<?php echo url('/assets/css/swiper-bundle.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo url('/assets/css/main.css'); ?>">
    <link rel="stylesheet" href="<?php echo url('/assets/css/hero.css'); ?>">
    <link rel="stylesheet" href="<?php echo url('/assets/css/custom.css'); ?>">
    <link rel="stylesheet" href="<?php echo url('/assets/css/theme-hs.css'); ?>">
    <!-- Board/Notice styles -->
    <link rel="stylesheet" href="<?php echo url('/assets/css/board.css'); ?>">
    <link rel="stylesheet" href="<?php echo url('/assets/css/pages/notice.css'); ?>">
    <!-- Introduction pages styles -->
    <link rel="stylesheet" href="<?php echo url('/assets/css/pages/intro.css'); ?>">
    <?php if (!empty($disable_scroll_effects)) : ?>
    <style>
      html { scroll-behavior: auto !important; overflow-anchor: none; }
      body.no-scroll-script { overscroll-behavior: contain; }
    </style>
    <script>
      (function(){
        try {
          if ('scrollRestoration' in history) {
            history.scrollRestoration = 'manual';
          }
          // SSR 플래그 기반으로 초기 스크롤을 최상단으로 고정
          window.scrollTo(0, 0);
          document.addEventListener('DOMContentLoaded', function(){
            window.scrollTo(0, 0);
          });
          window.addEventListener('load', function(){
            setTimeout(function(){ window.scrollTo(0, 0); }, 0);
          });
          // bfcache 복원 시에도 최상단 유지
          window.addEventListener('pageshow', function(e){
            if (e.persisted) {
              window.scrollTo(0, 0);
            }
          });
        } catch(e) { /* noop */ }
      })();
    </script>
    <?php endif; ?>
  </head>
  <body class="<?php echo htmlspecialchars(implode(' ', array_filter(array_merge(['webpage'], $body_classes)))); ?>">
    <script>
    // Global toast utility for front (idempotent)
    (function(){
      if (!window.showToast){
        window.showToast = function(message, type){
          var wrap = document.getElementById('toastWrap');
          if (!wrap){
            wrap = document.createElement('div');
            wrap.id = 'toastWrap';
            wrap.className = 'fixed top-4 right-4 z-50 space-y-2';
            document.body.appendChild(wrap);
          }
          var el = document.createElement('div');
          var clsMap = { info:'bg-gray-800 text-white', success:'bg-green-600 text-white', warn:'bg-yellow-600 text-white', error:'bg-red-600 text-white' };
          el.className = 'px-4 py-2 rounded shadow ' + (clsMap[type]||clsMap.info);
          el.textContent = message;
          wrap.appendChild(el);
          setTimeout(function(){ el.style.opacity='0'; el.style.transition='opacity .3s'; setTimeout(function(){ el.remove(); }, 300); }, 2500);
        };
      }
    })();
    </script>
    <div class="wrap">
      <header class="header">
        <div class="header-cnt">
          <div class="header-logo">
                <span class="header-logo-main">
                  <a href="/"><img class="logo-white" src="<?php echo url('/assets/images/logo.png'); ?>" alt="Pohang City" /></a>
                </span>
               
        </div>
          
          <!-- PC용 메뉴 (데스크톱에서만 표시) -->
          <div class="container">
            <div class="header-inner js-header-inner">
              <?php include __DIR__ . "/nav.php"; ?>
            </div>
          </div>

          <!-- 햄버거 메뉴 버튼 (전체 화면 메뉴 토글) -->
          <div class="header-burger js-header-burger" data-mobile-menu-toggle>
            <div class="header-burger-inner">
                <span class="header-burger-line"></span>
                <span class="header-burger-line"></span>
                <span class="header-burger-line"></span>
            </div>
          </div>
        </div>
      </header>

      <div class="mobile-menu-overlay" data-mobile-menu-overlay aria-hidden="true">
        <div class="mobile-menu-panel" role="dialog" aria-modal="true" aria-label="전체 메뉴">
          <button type="button" class="mobile-menu-close" data-mobile-menu-close aria-label="닫기">
            <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" width="24" height="24" aria-hidden="true">
              <path d="M6 6l12 12M18 6L6 18" stroke="#111" stroke-width="2" stroke-linecap="round" />
            </svg>
          </button>
          <div class="mobile-menu-content">
            <?php include __DIR__ . "/nav.php"; ?>
          </div>
        </div>
      </div>

      <script>
      (function(){
        var toggleEls = document.querySelectorAll('[data-mobile-menu-toggle]');
        var overlay = document.querySelector('[data-mobile-menu-overlay]');
        var closeBtn = document.querySelector('[data-mobile-menu-close]');
        var body = document.body;
        if (!overlay) return;
        
        function ensureNoticeNewsSubmenuOpen(){
          try {
            if (window.innerWidth > 992) return; // 모바일 전용
            var path = (location.pathname || '/').replace(/\/+$/, '/') || '/';
            if (path.indexOf('/notice/news/') !== 0) return;
            var container = document.querySelector('.mobile-menu-content');
            if (!container) return;
            // /notice/ 섹션의 1Depth 항목을 찾아 active 보장
            var items = container.querySelectorAll('.nav-item.dropdown');
            items.forEach(function(item){
              var a = item.querySelector('.nav-link');
              if (!a) return;
              var hrefPath = '';
              try { hrefPath = new URL(a.getAttribute('href'), location.origin).pathname; } catch(e) { hrefPath = a.getAttribute('href') || ''; }
              hrefPath = (hrefPath || '/').replace(/\/+$/, '/') || '/';
              if (hrefPath.indexOf('/notice/') === 0) {
                item.classList.add('active');
              }
            });
          } catch(e) { /* noop */ }
        }

        function togglePanel(){ 
          var isOpen = overlay.classList.contains('active');
          if (isOpen) {
            overlay.classList.remove('active'); 
            body.classList.remove('mobile-menu-open');
          } else {
            overlay.classList.add('active'); 
            body.classList.add('mobile-menu-open');
            // 모바일에서 /notice/news/ 진입 시 서브메뉴 자동 펼침
            ensureNoticeNewsSubmenuOpen();
          }
        }
        
        function closePanel(){ 
          overlay.classList.remove('active'); 
          body.classList.remove('mobile-menu-open'); 
        }
        
        // 햄버거 버튼 클릭 시 메뉴 토글
        toggleEls.forEach(function(el){ 
          el.addEventListener('click', function(e){ 
            e.preventDefault(); 
            togglePanel(); 
          }); 
        });
        
        // 패널 닫기 버튼 클릭 시 닫기
        if (closeBtn) {
          closeBtn.addEventListener('click', function(e){ 
            e.preventDefault(); 
            closePanel(); 
          });
        }
        
        // 오버레이 배경 클릭 시 닫기
        overlay.addEventListener('click', function(e){ 
          if (e.target === overlay) { 
            closePanel(); 
          } 
        });
        
        // ESC 키로 닫기
        document.addEventListener('keydown', function(e){ 
          if (e.key === 'Escape' && overlay.classList.contains('active')) { 
            closePanel(); 
          } 
        });
        
        // 모바일 메뉴 내 드롭다운 토글
        var mobileNavItems = document.querySelectorAll('.mobile-menu-content .nav-item.dropdown');
        mobileNavItems.forEach(function(item){
          var link = item.querySelector('.nav-link');
          if (link) {
            link.addEventListener('click', function(e){
              e.preventDefault();
              item.classList.toggle('active');
            });
          }
        });

        // 만약 최초 로드 시 이미 메뉴가 열려있다면(드문 케이스) 한 번 보장
        if (overlay.classList.contains('active')) {
          ensureNoticeNewsSubmenuOpen();
        }
      })();
      </script>

      