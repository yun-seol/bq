<?php
  try {
    if (function_exists('getCurrentPageId')) {
      $pid = getCurrentPageId();
    } else {
      $pid = '';
    }
    if ($pid !== 'home') {
     // include_once __DIR__ . '/uservote.php';
    }
  } catch (Throwable $e) {
    // ignore
  }
?>

<footer class="footer">
        <div class="container-big">
          <div class="footer-items" style="display:flex; flex-direction:column; gap:8px;">
            <div class="footer-item" style="display:flex; align-items:center; justify-content:center; gap:16px; flex-wrap:nowrap; white-space:nowrap;">
              <div class="footer-logo" style="display:flex; align-items:center; gap:10px;"><span class="footer-logo-main"><img src="<?php echo url('/assets/images/logo.png'); ?>" /></span></div>
              <div class="footer-links">
                <ul style="display:flex; align-items:center; gap:12px; list-style:none; margin:0; padding:0; white-space:nowrap;">
                  <li><a href="/legal/copyright-policy/ ">저작권정책</a></li>
                  <li><a href="/legal/terms/ ">이용 약관</a></li>
                  <li><a href="/legal/privacy-policy/ ">개인 정보 보호방침</a></li>
                </ul>
              </div>
            </div>
            <div class="footer-item" style="display:flex; align-items:center; justify-content:center; white-space:nowrap;">
                 <ul style="display:flex; align-items:center; gap:16px; list-style:none; margin:0; padding:0; white-space:nowrap;">
                    <li>
                        <i class="fas fa-map"></i>포항시 북구 양덕동 581번지
                    </li>
                    
                    <li>
                        <i class="fas fa-phone-square"></i> 054-280-9700
                    </li>
                    <li>
                        <i class="fas fa-envelope"></i>phsisul9700@gmail.com
                    </li>
                  </ul>
            </div>
            <div class="footer-item" style="display:flex; align-items:center; justify-content:center;">
              <p class="copyright" style="margin:0;">@bq.phsisul.kr 2025 All Rights Resevered</p>
            </div>
           
          </div>
        </div>
      </footer>
    </div>
    <?php // 자동 스크롤 방지: no-scroll-script가 있으면 로드 시 최상단 고정 및 스크롤 복원 비활성화 ?>
    <script>
      (function(){
        try {
          var body = document.body;
          var isSubpage = body && body.classList.contains('is-subpage');
          var hasNoScroll = body && body.classList.contains('no-scroll-script');
          // 서브페이지가 아니고 no-scroll-script 플래그가 있을 때만 최상단 고정
          if (!isSubpage && hasNoScroll) {
            if ('scrollRestoration' in history) {
              history.scrollRestoration = 'manual';
            }
            window.scrollTo(0, 0);
            window.addEventListener('load', function(){
              setTimeout(function(){
                window.scrollTo({ top: 0, left: 0, behavior: 'auto' });
              }, 0);
            });
          }
        } catch(e) { /* noop */ }
      })();
    </script>
    <?php 
    // 강력한 캐시 버스팅
    $cacheBuster = '?cb=' . time() . rand(1000, 9999);
    ?>
    <script src="<?php echo url('/assets/js/jquery.min.js'); ?>"></script>
    <script src="<?php echo url('/assets/js/swiper-bundle.min.js'); ?>"></script>
    <script>
      // Swiper 로드 확인
      if (typeof Swiper === 'undefined') {
        console.error('Swiper library failed to load!');
      } else {
        console.log('Swiper loaded successfully');
      }
    </script>
    <script src="<?php echo url('/assets/js/hero.js') . $cacheBuster; ?>"></script>
    <script src="<?php echo url('/assets/js/header-toggle.js') . $cacheBuster; ?>"></script>
    <script src="<?php echo url('/assets/js/hover-panels.js') . $cacheBuster; ?>"></script>
    <script src="<?php echo url('/assets/js/main.js') . $cacheBuster; ?>"></script>
    <script>
      window.addEventListener('load', function(){
        window.scrollTo({ top: 0, left: 0, behavior: 'auto' });
      });
    </script>
  </body>
</html>