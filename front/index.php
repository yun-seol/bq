<?php
require_once './includes/config.php';
require_once ROOT_PATH . '/admin/config/Database.php';
include_once __DIR__ . '/includes/header.php';

// 페이지 타이틀(optional)
$page_title = $page_title ?? '포항식물원';

// 템플릿 자산 사용 여부 (header/footer에서 CSS/JS 자동 로드)
$use_architecture_theme = true;
// 템플릿과 조화를 위한 body 클래스 (페이드 효과 제거: animsition 미사용)
$body_class = trim(($body_class ?? '') . ' webpage');

// 컨텐츠 버퍼링 시작
ob_start();
?>

<?php
try {
  $db = Database::getInstance();
  $heroItems = $db->query(
    "SELECT * FROM ".DB_PREFIX."main_images WHERE is_active = 1 AND (position IS NULL OR position = 'main') ORDER BY sort_order ASC, id DESC"
  )->results();
} catch (Exception $e) {
  $heroItems = [];
}
?>

<?php
$activePopups = [];
try {
  $db = Database::getInstance();
  $now = date('Y-m-d H:i:s');
  $items = $db->query("SELECT * FROM ".DB_PREFIX."popups WHERE is_active=1 AND (start_date IS NULL OR start_date<=?) AND (end_date IS NULL OR end_date>=?) ORDER BY sort_order ASC, id DESC", [$now, $now])->results();
  $todayKey = date('Ymd');
  foreach ($items as $it) {
    $ck = $_COOKIE['hide_popup_'.(int)$it->id] ?? '';
    if ($ck !== $todayKey) { $activePopups[] = $it; }
  }
} catch (Exception $e) { $activePopups = []; }
?>
<?php if (!empty($activePopups)): ?>
 <?php $isMultiPopups = count($activePopups) > 1; ?>
<div id="popup-overlay" class="popup-overlay" style="position:fixed; inset:0; background:rgba(0,0,0,.55); display:flex; align-items:center; justify-content:center; z-index:9999;">
  <div class="popup-modal" role="dialog" aria-modal="true" style="position:relative; width:<?php echo $isMultiPopups ? 'min(900px, 92vw)' : 'min(500px, 92vw)'; ?>; max-width:92vw; max-height:<?php echo $isMultiPopups ? '90vh' : 'min(500px, 90vh)'; ?>; background:#fff; border-radius:12px; overflow:hidden; box-shadow:0 10px 30px rgba(0,0,0,.25); <?php echo $isMultiPopups ? '' : 'display:flex; flex-direction:column;'; ?>">
    <button type="button" class="popup-close" aria-label="닫기" style="position:fixed; right:16px; top:16px; width:44px; height:44px; border:0; background:rgba(0,0,0,.4); color:#fff; border-radius:50%; font-size:28px; line-height:1; cursor:pointer; z-index:2147483647">×</button>
    <?php if ($isMultiPopups): ?>
    <div class="swiper popup-swiper" style="--h:60vh; --mh:520px;">
      <div class="swiper-wrapper">
        <?php foreach ($activePopups as $p): ?>
        <div class="swiper-slide" data-id="<?php echo (int)$p->id; ?>" style="display:flex; align-items:stretch; justify-content:center; height:var(--h); min-height:var(--mh);">
          <?php $img = trim((string)($p->image_url ?? '')); $link = trim((string)($p->link_url ?? '')); $content = (string)($p->content ?? ''); $hasImg = $img !== ''; $hasCaption = preg_replace('/[\s\x{00A0}]+/u', '', html_entity_decode(strip_tags($content), ENT_QUOTES)) !== ''; ?>
          <div class="popup-item" style="flex:1; display:flex; align-items:center; justify-content:center; background:#000; position:relative;">
            <?php if ($hasImg): ?>
              <?php if ($link !== ''): ?><a href="<?php echo htmlspecialchars($link, ENT_QUOTES); ?>" style="display:block; width:100%; height:100%;" target="_blank" rel="noopener"><?php endif; ?>
              <img src="<?php echo htmlspecialchars($img, ENT_QUOTES); ?>" alt="popup" style="width:100%; height:100%; object-fit:contain; background:#000;">
              <?php if ($link !== ''): ?></a><?php endif; ?>
            <?php endif; ?>
            <?php if ($hasCaption): ?>
              <div class="popup-caption" style="position:absolute; left:0; right:0; bottom:0; max-height:40%; overflow:auto; background:rgba(255,255,255,.96); color:#111; padding:12px 16px; font-size:14px; line-height:1.6;">
                <?php echo $content; ?>
              </div>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="swiper-pagination"></div>
      <div class="swiper-button-prev"></div>
      <div class="swiper-button-next"></div>
    </div>
    <?php else: ?>
    <?php $p = $activePopups[0]; $img = trim((string)($p->image_url ?? '')); $link = trim((string)($p->link_url ?? '')); $content = (string)($p->content ?? ''); ?>
    <div class="popup-single" data-id="<?php echo (int)$p->id; ?>" style="display:flex; align-items:center; justify-content:center; width:100%; flex:1; min-height:0; background:#000; position:relative;">
      <?php if ($img !== ''): ?>
        <?php if ($link !== ''): ?><a href="<?php echo htmlspecialchars($link, ENT_QUOTES); ?>" style="display:block; width:100%; height:100%;" target="_blank" rel="noopener"><?php endif; ?>
        <img src="<?php echo htmlspecialchars($img, ENT_QUOTES); ?>" alt="popup" style="display:block; width:100%; height:100%; object-fit:contain; background:#000;">
        <?php if ($link !== ''): ?></a><?php endif; ?>
      <?php endif; ?>
      <?php $hasCaption = preg_replace('/[\s\x{00A0}]+/u', '', html_entity_decode(strip_tags($content), ENT_QUOTES)) !== ''; ?>
      <?php if ($hasCaption): ?>
        <div class="popup-caption" style="position:absolute; left:0; right:0; bottom:0; max-height:40%; overflow:auto; background:rgba(255,255,255,.96); color:#111; padding:12px 16px; font-size:14px; line-height:1.6;">
          <?php echo $content; ?>
        </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>
    <div class="popup-foot" style="display:flex; align-items:center; justify-content:space-between; gap:12px; padding:10px 14px; border-top:1px solid #eee; background:#fafafa; position:relative; z-index:2147483646;">
      <label style="display:flex; align-items:center; gap:8px; font-size:14px; color:#333;"><input type="checkbox" id="popup-hide-today"> 오늘 하루 보지 않기</label>
      <button type="button" id="popup-close-btn" class="popup-close" onclick="if(window.__popupClose){window.__popupClose();} return false;" style="padding:6px 12px; border:1px solid #ddd; background:#fff; border-radius:6px; cursor:pointer; pointer-events:auto;">닫기</button>
    </div>
  </div>
</div>
<script>
(function(){
  function setCookie(n,v,a){ document.cookie=n+'='+encodeURIComponent(v)+'; path=/; max-age='+(a||86400)+'; SameSite=Lax'; }
  function todayKey(){ var d=new Date(); return ''+d.getFullYear()+('0'+(d.getMonth()+1)).slice(-2)+('0'+d.getDate()).slice(-2); }
  function getAllIds(){
    var ids=[];
    document.querySelectorAll('.popup-single, .popup-swiper .swiper-slide').forEach(function(el){ var id=el.getAttribute('data-id'); if(id && ids.indexOf(id)<0) ids.push(id); });
    return ids;
  }
  function getCurrentId(){
    var s=document.querySelector('.popup-single'); if(s) return s.getAttribute('data-id');
    var w=document.querySelector('.popup-swiper'); if(w&&window.Swiper){ var i=w.__inst; if(i){ var el=i.slides[i.activeIndex]; if(el) return el.getAttribute('data-id'); } }
    var f=document.querySelector('.popup-swiper .swiper-slide'); return f?f.getAttribute('data-id'):null;
  }
  function hideOverlay(){ var ov=document.getElementById('popup-overlay'); if(ov && ov.parentNode){ ov.parentNode.removeChild(ov); } }
  function removeCurrentSlideOrClose(){
    var s=document.querySelector('.popup-single'); if(s){ hideOverlay(); return; }
    var w=document.querySelector('.popup-swiper'); if(w&&window.Swiper){ var inst=w.__inst; if(inst){ if(inst.slides.length<=1){ hideOverlay(); return; } inst.removeSlide(inst.activeIndex); inst.update(); return; } }
    hideOverlay();
  }
  function applyHideToday(toAll){
    var key=todayKey();
    if(toAll){ getAllIds().forEach(function(id){ setCookie('hide_popup_'+id, key, 86400); }); }
    else { var id=getCurrentId(); if(id){ setCookie('hide_popup_'+id, key, 86400); } }
  }
  function onCloseRequested(){
    var chk=document.getElementById('popup-hide-today');
    if(chk && chk.checked){ applyHideToday(true); }
    hideOverlay();
  }
  function init(){
    var ov=document.getElementById('popup-overlay'); if(!ov) return;
    // 오버레이를 body 최상단으로 이동하여 스택 컨텍스트/transform 간섭 제거
    try {
      if(document.body && ov.parentNode!==document.body){ document.body.appendChild(ov); }
      ov.style.zIndex = '2147483647';
    } catch(e){}
    // 버튼 클릭(이벤트 위임, capture 단계에서 우선 처리)
    document.addEventListener('click', function(e){
      var btn=e.target.closest('.popup-close');
      if(btn){ e.preventDefault(); e.stopImmediatePropagation(); e.stopPropagation(); onCloseRequested(); }
    }, true);
    document.addEventListener('touchend', function(e){
      var btn=e.target.closest('.popup-close');
      if(btn){ e.preventDefault(); e.stopImmediatePropagation(); e.stopPropagation(); onCloseRequested(); }
    }, {passive:true, capture:true});
    // 하단 닫기 버튼 직접 바인딩 (우선순위 보장)
    var directBtn = document.getElementById('popup-close-btn');
    if (directBtn) {
      try {
        directBtn.addEventListener('click', function(e){ e.preventDefault(); e.stopImmediatePropagation(); e.stopPropagation(); onCloseRequested(); }, true);
        directBtn.addEventListener('touchend', function(e){ e.preventDefault(); e.stopImmediatePropagation(); e.stopPropagation(); onCloseRequested(); }, {passive:true, capture:true});
      } catch(err) {}
    }
    // 배경 클릭 시 닫기 (모달 내부 클릭은 무시)
    ov.addEventListener('click', function(e){ if(e.target===ov){ onCloseRequested(); } });
    ov.addEventListener('touchend', function(e){ if(e.target===ov){ onCloseRequested(); } }, {passive:true});
    // ESC 키로 닫기
    document.addEventListener('keydown', function(e){ if(e.key==='Escape'){ onCloseRequested(); } });
    // 전역 닫기함수(인라인 onclick 대비)
    window.__popupClose = function(){ onCloseRequested(); };
    // 캐러셀 초기화
    var w=document.querySelector('.popup-swiper');
    if(w && typeof Swiper!=='undefined'){
      try { var i=new Swiper(w,{slidesPerView:1,spaceBetween:0,pagination:{el:w.querySelector('.swiper-pagination'),clickable:true},navigation:{nextEl:w.querySelector('.swiper-button-next'),prevEl:w.querySelector('.swiper-button-prev')},loop:false,speed:400}); w.__inst=i; } catch(err) {}
    }
  }
  if(document.readyState==='loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
</script>
<?php endif; ?>

<section class="simple-hero">
  <div class="swiper simple-hero-swiper">
    <div class="swiper-wrapper">
      <?php if (!empty($heroItems)): ?>
        <?php $total = count($heroItems); $index = 1; ?>
        <?php foreach ($heroItems as $item): ?>
          <?php
            $title = $item->main_title ?? $item->title ?? '';
            $subtitle = $item->sub_title ?? '';
            $mediaType = $item->media_type ?? 'image';
            $imageUrl = $item->image_url ?? '';
            $videoUrl = $item->video_url ?? '';
            $linkUrl = $item->link_url ?? '';
            $isVideo = ($mediaType === 'video' && $videoUrl);
            $mediaHtml = '';
            $isFirst = ($index === 1);
            if ($isVideo) {
              if (preg_match('/youtube\.com|youtu\.be/', $videoUrl)) {
                if (preg_match('/youtu\.be\/([A-Za-z0-9_-]+)/', $videoUrl, $m)) {
                  $embedUrl = 'https://www.youtube.com/embed/' . $m[1];
                } else {
                  $embedUrl = str_replace('watch?v=', 'embed/', $videoUrl);
                }
                if (strpos($embedUrl, '?') === false) { $embedUrl .= '?'; } else { $embedUrl .= '&'; }
                $embedUrl .= 'autoplay=1&mute=1&playsinline=1';
                $mediaHtml = '<iframe src="'.htmlspecialchars($embedUrl, ENT_QUOTES).'" class="simple-hero__iframe" allow="autoplay; fullscreen" allowfullscreen loading="'.($isFirst ? 'eager' : 'lazy').'" fetchpriority="'.($isFirst ? 'high' : 'low').'" referrerpolicy="no-referrer-when-downgrade" title="Hero video"></iframe>';
              } else {
                $poster = htmlspecialchars($imageUrl ?: url('/assets/images/1920x768.png'), ENT_QUOTES);
                $preload = $isFirst ? 'auto' : 'metadata';
                $mediaHtml = '<video src="'.htmlspecialchars($videoUrl, ENT_QUOTES).'" muted autoplay playsinline webkit-playsinline preload="'.$preload.'" poster="'.$poster.'"></video>';
              }
            } else {
              $mediaHtml = '<img src="'.htmlspecialchars($imageUrl, ENT_QUOTES).'" alt="'.htmlspecialchars($title, ENT_QUOTES).'" '.($isFirst ? 'loading="eager" fetchpriority="high"' : 'loading="lazy" fetchpriority="low" decoding="async"').' />';
            }
          ?>
          <div class="swiper-slide">
            <div class="simple-hero__video">
              <?php echo $mediaHtml; ?>
            </div>
            <div class="simple-hero__overlay"></div>
            <div class="simple-hero__content">
              <?php if ($title): ?><h1 class="simple-hero__title"><?php echo htmlspecialchars($title, ENT_QUOTES, 'UTF-8'); ?></h1><?php endif; ?>
              <?php if ($subtitle): ?><p class="simple-hero__subtitle"><?php echo htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
              <?php if ($linkUrl): ?><a href="<?php echo htmlspecialchars($linkUrl, ENT_QUOTES, 'UTF-8'); ?>" class="simple-hero__cta">자세히 보기</a><?php endif; ?>
              <div class="simple-hero__progress">
                <span class="progress-current"><?php echo $index; ?></span>
                <div class="progress-bar"><div class="progress-bar__fill"></div></div>
                <span class="progress-total"><?php echo $total; ?></span>
              </div>
            </div>
          </div>
        <?php $index++; endforeach; ?>
      <?php else: ?>
        <div class="swiper-slide">
          <div class="simple-hero__video">
            <img src="<?php echo url('/assets/images/1920x768.png'); ?>" alt="Hero placeholder" loading="eager" fetchpriority="high">
          </div>
          <div class="simple-hero__overlay"></div>
          <div class="simple-hero__content">
            <h1 class="simple-hero__title">콘텐츠 준비 중입니다</h1>
            <p class="simple-hero__subtitle">빠른 시일 내에 업데이트될 예정입니다.</p>
          </div>
        </div>
      <?php endif; ?>
    </div>
    <div class="simple-hero__pagination swiper-pagination"></div>
    <div class="simple-hero__nav simple-hero__prev swiper-button-prev"></div>
    <div class="simple-hero__nav simple-hero__next swiper-button-next"></div>
    
  </div>
</section>

<script>
  window.addEventListener('load', function(){
    (function(){
      var hero = document.querySelector('.simple-hero-swiper');
      if (!hero) return;
      var slides = hero.querySelectorAll('.swiper-slide');
      var firstStarted = false;
      slides.forEach(function(slide, idx){
        var v = slide.querySelector('video');
        if (!v) return;
        if (idx !== 0) {
          try { v.removeAttribute('loop'); } catch(e){}
        } else {
          try { v.setAttribute('loop',''); } catch(e){}
        }
        v.classList.add('vh-transition');
        if (slide.classList.contains('swiper-slide-active')) v.classList.add('vh-visible');
        else v.classList.remove('vh-visible');
        v.addEventListener('play', function(){
          v.classList.add('vh-visible');
        });
        v.addEventListener('ended', function(){});
      });
      var inst = hero.swiper || hero.__inst;
      if (inst && inst.on){
        inst.on('slideChangeTransitionEnd', function(){
          slides.forEach(function(slide){
            var v = slide.querySelector('video');
            if (!v) return;
            if (slide.classList.contains('swiper-slide-active')){
              v.classList.add('vh-visible');
              try{ v.play(); }catch(e){}
            } else {
              v.classList.remove('vh-visible');
              try{ v.pause(); v.currentTime = 0; }catch(e){}
            }
          });
        });
      }
      // 초기 활성 슬라이드 기준으로 가시성 동기화
      slides.forEach(function(slide){
        var v = slide.querySelector('video');
        if (!v) return;
        if (slide.classList.contains('swiper-slide-active')) v.classList.add('vh-visible');
        else v.classList.remove('vh-visible');
      });
      try {
        var initial = hero.querySelector('.swiper-slide-active') || slides[0];
        if (initial) {
          var iv = initial.querySelector('video');
          if (iv) {
            iv.muted = true;
            try{ iv.setAttribute('preload','auto'); }catch(e){}
            try{ iv.play(); }catch(e){}
          }
        }
      } catch(e){}
    })();
  });
</script>

<!-- Slogan (Hwaseung style) -->
<div class="section-slogan-wrapper aos-init" data-aos="fade-up" data-aos-duration="500">
  <div class="section-subtit">
    <span>환호공원 식물원은</span>
    <div class="line" aria-hidden="true"></div>
  </div>
  <p>
    <span>도심 속 자연을  담은 </span>
    <span>세계를 선사합니다</span>
  </p>

</div>

<style>
/* 슬로건 반응형 표시 */
.section-slogan-wrapper .desktop-only {
  display: block;
}
.section-slogan-wrapper .mobile-only {
  display: none;
}

@media (max-width: 768px) {
  .section-slogan-wrapper .desktop-only {
    display: none;
  }
  .section-slogan-wrapper .mobile-only {
    display: block;
  }
}
</style>

<!-- Expanding Panels (4 items) -->
<section class="section expanding-panels">
  <div class="container">
    <div class="panels" data-expanding-panels>
      <a class="panel" href="/intro/about/" style="--bg:url('/assets/images/main_img2.png')">
        <div class="panel__overlay"></div>
        <div class="panel__content">
          <h3 class="panel__title">식물원소개</h3>
          <p class="panel__desc">포항식물원을 소개 합니다.</p>
        </div>
      </a>
      <a class="panel" href="/plants/introduction/#" style="--bg:url('/assets/images/main_img1.png')">
        <div class="panel__overlay"></div>
        <div class="panel__content">
          <h3 class="panel__title">식물정보</h3>
          <p class="panel__desc">보유 식물에 대한 다양한 정보를 제공합니다.</p>
        </div>
      </a>
      <a class="panel" href="/reservation/program/" style="--bg:url('/assets/images/main_img3.png')">
        <div class="panel__overlay"></div>
        <div class="panel__content">
          <h3 class="panel__title">방문예약</h3>
          <p class="panel__desc">단체 방문을 위한 예약 시스템입니다다</p>
        </div>
      </a>
      <a class="panel" href="/intro/guide/" style="--bg:url('/assets/images/main_img4.png')">
        <div class="panel__overlay"></div>
        <div class="panel__content">
          <h3 class="panel__title">시설이용</h3>
          <p class="panel__desc">다양한 시설에 대한 정보를 제공합니다.</p>
        </div>
      </a>
    </div>
  </div>
 
</section>

<style>
/* 모바일에서 슬라이더로 변경 */
@media (max-width: 768px) {
  .expanding-panels .panels {
    display: block !important;
    overflow: hidden;
    position: relative;
    height: auto !important;
  }
  .expanding-panels .panels.swiper-container .swiper-slide {
    display: flex !important;
    width: 100% !important;
    min-height: 400px;
    flex: none !important;
  }
  /* Active 슬라이드 스타일 */
  .expanding-panels .swiper-slide .panel {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: flex-end;
    padding: 24px;
  }
  .expanding-panels .swiper-slide-active .panel::before {
    opacity: 0.7 !important;
  }
  .expanding-panels .swiper-slide-active .panel__content {
    opacity: 1 !important;
    transform: translateY(0) !important;
  }
  .expanding-panels .swiper-slide-active .panel__desc {
    display: block !important;
  }
  .expanding-panels .swiper-pagination {
    position: relative;
    margin-top: 20px;
  }
}

.simple-hero__video video.vh-transition { opacity: 0; transition: opacity 1s ease; }
.simple-hero__video video.vh-transition.vh-visible { opacity: 1; }
</style>

<script>
(function(){
  if (window.innerWidth <= 768) {
    function initExpandingPanelsSwiper() {
      if (typeof Swiper === 'undefined') {
        console.warn('[expanding-panels] Swiper not loaded yet');
        return;
      }
      
      var panelsContainer = document.querySelector('.expanding-panels .panels');
      if (!panelsContainer) return;
      if (panelsContainer.__swiperInitialized) return;
      
      var panels = Array.from(panelsContainer.querySelectorAll('.panel'));
      if (panels.length === 0) return;
      
      // Swiper 구조로 변경
      panelsContainer.classList.add('swiper-container');
      var wrapper = document.createElement('div');
      wrapper.className = 'swiper-wrapper';
      
      panels.forEach(function(panel){
        var slide = document.createElement('div');
        slide.className = 'swiper-slide';
        slide.appendChild(panel);
        wrapper.appendChild(slide);
      });
      
      panelsContainer.innerHTML = '';
      panelsContainer.appendChild(wrapper);
      
      // 페이지네이션 추가
      var pagination = document.createElement('div');
      pagination.className = 'swiper-pagination';
      panelsContainer.appendChild(pagination);
      
      // Swiper 초기화 - 한 번에 하나씩 active 상태로 표시
      try {
        new Swiper(panelsContainer, {
          slidesPerView: 1,
          spaceBetween: 16,
          centeredSlides: true,
          pagination: {
            el: '.expanding-panels .swiper-pagination',
            clickable: true,
            dynamicBullets: true
          },
          autoplay: {
            delay: 4000,
            disableOnInteraction: false
          },
          loop: true,
          effect: 'slide',
          speed: 600,
          on: {
            init: function() {
              // 초기 active 슬라이드 설정
              this.slides.forEach(function(slide) {
                var panel = slide.querySelector('.panel');
                if (panel) {
                  panel.classList.remove('is-hover');
                }
              });
              var activeSlide = this.slides[this.activeIndex];
              if (activeSlide) {
                var activePanel = activeSlide.querySelector('.panel');
                if (activePanel) {
                  activePanel.classList.add('is-hover');
                }
              }
            },
            slideChange: function() {
              // 슬라이드 변경 시 active 상태 업데이트
              this.slides.forEach(function(slide) {
                var panel = slide.querySelector('.panel');
                if (panel) {
                  panel.classList.remove('is-hover');
                }
              });
              var activeSlide = this.slides[this.activeIndex];
              if (activeSlide) {
                var activePanel = activeSlide.querySelector('.panel');
                if (activePanel) {
                  activePanel.classList.add('is-hover');
                }
              }
            }
          }
        });
        panelsContainer.__swiperInitialized = true;
      } catch(e) {
        console.error('[expanding-panels] Swiper init failed:', e);
      }
    }
    
    window.addEventListener('load', function(){
      // Swiper가 로드될 때까지 대기
      if (typeof Swiper !== 'undefined') {
        initExpandingPanelsSwiper();
      } else {
        // 최대 3초 대기
        var attempts = 0;
        var checkSwiper = setInterval(function(){
          attempts++;
          if (typeof Swiper !== 'undefined') {
            clearInterval(checkSwiper);
            initExpandingPanelsSwiper();
          } else if (attempts > 30) {
            clearInterval(checkSwiper);
            console.warn('[expanding-panels] Swiper library not loaded after 3s');
          }
        }, 100);
      }
    });
  }
})();
</script>

<div class="section-info-wrapper aos-init" data-aos="fade-up" data-aos-duration="500">
  <div class="section-subtit">
    <span>환호 식물원은</span>
    <div class="line" aria-hidden="true"></div>
  </div>
  <p>
    <span>다양한 식물에 대한 </span>
    <span>정보를 제공합니다.</span>
  </p>

</div>

<section class="section plants">
  <div class="plants-slider">
    <div class="swiper-container js-plants" data-endpoint="<?php echo url('/api/plants/lastest.php'); ?>?size=10">
      <div class="swiper-wrapper"></div>
      <div class="swiper-pagination"></div>
    </div>
  </div>
</section>

<script>
  window.addEventListener('load', function(){
    (function(){
      var box = document.querySelector('.js-plants');
      if (!box) return;
      if (typeof Swiper === 'undefined') {
        console.warn('[plants] Swiper not loaded');
        return;
      }
      var endpoint = box.getAttribute('data-endpoint');
      function makeSlide(it){
        var img = it.image_url || '<?php echo url('/assets/images/484x474.png'); ?>';
        var title = it.title || '';
        var sub = it.subtitle || '';
        var href = it.url || ('<?php echo url('/plants/introduction/view.php'); ?>?id=' + encodeURIComponent(it.id||''));
        return '\
          <div class="swiper-slide">\
            <a class="plant-card" href="'+ href +'">\
              <div class="plant-card__img"><img src="'+ img +'" alt="'+ (title||'') +'" loading="lazy" decoding="async"></div>\
              <div class="plant-card__info">\
                <div class="plant-card__name">'+ title +'</div>\
                <div class="plant-card__sci">'+ (sub||'') +'</div>\
              </div>\
            </a>\
          </div>';
      }
      fetch(endpoint)
        .then(function(r){ return r.json(); })
        .then(function(json){
          var items = json && (json.items || (json.data && json.data.items)) || [];
          box.querySelector('.swiper-wrapper').innerHTML = items.map(makeSlide).join('');
          try {
            new Swiper(box, {
              slidesPerView: 1.2,
              spaceBetween: 12,
              pagination: { el: box.querySelector('.swiper-pagination'), clickable: true },
              breakpoints: {
                600: { slidesPerView: 2.2, spaceBetween: 12 },
                900: { slidesPerView: 3.2, spaceBetween: 16 },
                1200:{ slidesPerView: 4, spaceBetween: 18 }
              }
            });
          } catch(e) {
            console.error('[plants] Swiper init failed:', e);
          }
        })
        .catch(function(){ /* noop */ });
    })();
  });
</script>


<!-- Slogan for Programs -->
<div class="section-experience-wrapper aos-init" data-aos="fade-down" data-aos-duration="500">
  <div class="section-subtit">
    <span>주요시설안내</span>
    <div class="line" aria-hidden="true"></div>
  </div>
  <p>
    <span>다양한 편의시설을 통헤</span>
    <span>식물원을 더욱 편리하게 이용할 수 있습니다.</span>
  </p>

</div>

<section class="section testimonials">
  <div class="container">
    <div class="testimonials-slider">
      <div class="swiper-container js-reviews">
        <div class="swiper-wrapper">
          <div class="swiper-slide">
            <div class="testimonials-slide">
              <div class="testimonials-slide__img"><img src="<?php echo url('/assets/images/act-img-1.jpg'); ?>" alt="" loading="lazy" decoding="async"></div>
              <div class="testimonials-slide__info">
                <div class="testimonials-slide__header">
                  <h3 class="testimonials-slide__title">식물원</h3>
                </div>
                <div class="testimonials-slide__descr">사계절 내내 다양한 기후대의 식물을 가까이에서 관찰할 수 있는 공간입니다.<br/>열대·아열대 식물부터 희귀종까지 체계적으로 전시되어 있으며, 교육 프로그램과 연계된 해설도 제공됩니다.</div>
              </div>
            </div>
          </div>

          <div class="swiper-slide">
            <div class="testimonials-slide">
              <div class="testimonials-slide__img"><img src="<?php echo url('/assets/images/act-img-2.jpg'); ?>" alt="" loading="lazy" decoding="async"></div>
              <div class="testimonials-slide__info">
                <div class="testimonials-slide__header">
                  <h3 class="testimonials-slide__title">장미정원</h3>
                </div>
                <div class="testimonials-slide__descr">다채로운 품종의 장미가 계절별로 아름다운 향기와 색을 선사합니다. <br/> 포토스팟과 산책로가 조성되어 있어 사계절 내내 감성적인 정원을 즐길 수 있습니다.</div>
              </div>
            </div>
          </div>

          <div class="swiper-slide">
            <div class="testimonials-slide">
              <div class="testimonials-slide__img"><img src="<?php echo url('/assets/images/act-img-3.jpg'); ?>" alt=""></div>
              <div class="testimonials-slide__info">
                <div class="testimonials-slide__header">
                  <h3 class="testimonials-slide__title">야외정원</h3>
                </div>
                <div class="testimonials-slide__descr">광활한 초지와 수목이 어우러진 야외 공간으로, 계절별 테마화단과 자연학습 동선이 마련되어 있습니다. <br/>가족·연인과 함께 산책하며 식물과 자연을 오롯이 느껴보세요.</div>
              </div>
            </div>
          </div>
          
          
        <div class="swiper-pagination"></div>
      </div>
    </div>
  </div>
</section>

<style>
@media (max-width: 768px){
  .testimonials .swiper-pagination {
    position: relative;
    margin-top: 20px;
  }
}
</style>

<script>
  window.addEventListener('load', function(){
    (function(){
      var box = document.querySelector('.js-reviews');
      if (!box) {
        console.warn('[testimonials] Element not found');
        return;
      }
      if (typeof Swiper === 'undefined') {
        console.warn('[testimonials] Swiper not loaded');
        return;
      }
      
      try {
        var isMobile = window.innerWidth <= 768;
        var swiperReview = new Swiper('.js-reviews', {
          slidesPerView: isMobile ? 1 : 3,
          spaceBetween: 16,
          centeredSlides: isMobile,
          loop: true,
          loopedSlides: 7,
          slidesPerGroup: 1,
          initialSlide: 0,
          grabCursor: true,
          pagination: {
            el: '.testimonials .swiper-pagination',
            clickable: true,
            dynamicBullets: true
          },
          autoplay: isMobile ? {
            delay: 4000,
            disableOnInteraction: false
          } : false,
          effect: 'slide',
          speed: 600,
          on: {
            init: function() {
              console.log('[testimonials] Swiper initialized');
              // 초기 active 슬라이드 설정
              if (isMobile) {
                this.slides.forEach(function(slide) {
                  var panel = slide.querySelector('.testimonials-slide');
                  if (panel) {
                    panel.classList.remove('is-hover');
                  }
                });
                var activeSlide = this.slides[this.activeIndex];
                if (activeSlide) {
                  var activePanel = activeSlide.querySelector('.testimonials-slide');
                  if (activePanel) {
                    activePanel.classList.add('is-hover');
                  }
                }
              }
            },
            slideChange: function() {
              console.log('[testimonials] Real index:', this.realIndex);
              // 슬라이드 변경 시 active 상태 업데이트
              if (isMobile) {
                this.slides.forEach(function(slide) {
                  var panel = slide.querySelector('.testimonials-slide');
                  if (panel) {
                    panel.classList.remove('is-hover');
                  }
                });
                var activeSlide = this.slides[this.activeIndex];
                if (activeSlide) {
                  var activePanel = activeSlide.querySelector('.testimonials-slide');
                  if (activePanel) {
                    activePanel.classList.add('is-hover');
                  }
                }
              }
            }
          },
          breakpoints: {
            769:  { 
              slidesPerView: 2, 
              spaceBetween: 16, 
              centeredSlides: false,
              slidesPerGroup: 1
            },
            1100: { 
              slidesPerView: 3, 
              spaceBetween: 18, 
              centeredSlides: false,
              slidesPerGroup: 1
            },
            1200: { 
              slidesPerView: 3, 
              spaceBetween: 24, 
              centeredSlides: false,
              slidesPerGroup: 1
            }
          }
        });
        
        // 초기화 후 업데이트만 수행 (loopDestroy 제거)
        setTimeout(function() {
          swiperReview.update();
          console.log('[testimonials] Swiper updated and ready');
          console.log('[testimonials] Final slide count:', swiperReview.slides.length);
        }, 100);
      } catch(e) {
        console.error('[testimonials] Swiper init failed:', e);
      }
    })();
  });
</script>

<div class="section-news-wrapper aos-init" data-aos="fade-up" data-aos-duration="500">
  <div class="section-subtit">
    <span>식물원 소식 · 공고</span>
    <div class="line" aria-hidden="true"></div>
  </div>
  <p>
    <span>새로운 소식과 안내를</span>
    <span>가장 먼저 확인하세요</span>
  </p>
 
  <!-- 외부 내비 버튼 -->
  <div class="news-nav" aria-label="뉴스 슬라이드 내비게이션">
    <button class="news-nav-prev" type="button" aria-label="이전">‹</button>
    <button class="news-nav-next" type="button" aria-label="다음">›</button>
  </div>
</div>

<section class="section news">
  <div class="container">
    <div class="news-carousel">
      <div class="swiper-container js-news" data-endpoint-notice="<?php echo url('/api/notice/lastest.php'); ?>?size=8" data-endpoint-ann="<?php echo url('/api/announcement/lastest.php'); ?>?size=8">
        <div class="swiper-wrapper"></div>
      </div>
    </div>
  </div>
  <style>
    .news-card {
      display: block;
      background: #fff;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 2px 8px rgba(0,0,0,0.08);
      transition: all 0.3s ease;
      text-decoration: none;
      color: inherit;
    }
    .news-card:hover {
      box-shadow: 0 4px 16px rgba(0,0,0,0.12);
      transform: translateY(-2px);
    }
    .news-card__header {
      padding: 16px 16px 12px;
      border-bottom: 1px solid #f0f0f0;
    }
    .news-card__badge {
      display: inline-block;
      padding: 4px 10px;
      border-radius: 4px;
      font-size: 12px;
      font-weight: 600;
      margin-bottom: 8px;
    }
    .news-card__badge.badge--ann {
      background: #fef3c7;
      color: #92400e;
    }
    .news-card__badge.badge--noti {
      background: #dbeafe;
      color: #1e40af;
    }
    .news-card__title {
      font-size: 18px;
      font-weight: 600;
      color: #1f2937;
      line-height: 1.4;
      overflow: hidden;
      text-overflow: ellipsis;
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
    }
    .news-card__body {
      padding: 16px;
      display: flex;
      gap: 16px;
      align-items: flex-start;
    }
    .news-card__image {
      flex-shrink: 0;
      width: 80px;
      height: 80px;
      border-radius: 8px;
      overflow: hidden;
      background: #f3f4f6;
    }
    .news-card__image img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    .news-card__content {
      flex: 1;
      min-width: 0;
    }
    .news-card__excerpt {
      font-size: 14px;
      color: #6b7280;
      line-height: 1.6;
      margin-bottom: 12px;
      overflow: hidden;
      text-overflow: ellipsis;
      display: -webkit-box;
      -webkit-line-clamp: 3;
      -webkit-box-orient: vertical;
    }
    .news-card__date {
      font-size: 13px;
      color: #9ca3af;
    }
    
    @media (max-width: 768px) {
      .news-card__title {
        font-size: 16px;
      }
      .news-card__body {
        flex-direction: column;
      }
      .news-card__image {
        width: 100%;
        height: 160px;
      }
    }
  </style>
  <script>
    window.addEventListener('load', function(){
      (function(){
        var box = document.querySelector('.js-news');
        if (!box) return;
        if (typeof Swiper === 'undefined') {
          console.warn('[news] Swiper not loaded');
          return;
        }
      var epNotice = box.getAttribute('data-endpoint-notice');
      var epAnn = box.getAttribute('data-endpoint-ann');
      var fmtDate = function(dt){ try { return new Date(dt.replace(' ', 'T')).toISOString().slice(0,10).replace(/-/g,'.'); } catch(e){ return dt||''; } };
      function toArray(json){ return (json && (json.items || (json.data && json.data.items))) || []; }
      function stripHtml(s){ return String(s||'').replace(/<[^>]*>/g,'').replace(/\s+/g,' ').trim(); }
      function buildSlide(it, t){
        var href = '<?php echo url('/notice/announcement/view.php'); ?>' + '?id=' + encodeURIComponent(it.id) + '&t=' + t;
        var title = it.title || '';
        var date = fmtDate(it.created_at||'');
        var body = stripHtml(it.summary || it.content || '');
        var excerpt = body.length > 150 ? body.slice(0,150) + '…' : body;
        var badge = (t === 'announcement') ? '공고' : '알림';
        var badgeCls = (t === 'announcement') ? 'badge--ann' : 'badge--noti';
        
        // 이미지 처리 (image_url 또는 images 배열에서)
        var imageUrl = '';
        if (it.image_url) {
          imageUrl = it.image_url;
        } else if (it.images && Array.isArray(it.images) && it.images.length > 0) {
          imageUrl = it.images[0].url || '';
        }
        
        var imageHtml = imageUrl ? '<div class="news-card__image"><img src="'+ imageUrl +'" alt="'+ title +'" loading="lazy" decoding="async" /></div>' : '';
        
        return '\
          <div class="swiper-slide">\
            <a class="news-card" href="'+href+'">\            <div class="news-card__header">\
                <span class="news-card__badge '+badgeCls+'">'+ badge +'</span>\
                <div class="news-card__title">'+ title +'</div>\
              </div>\
              <div class="news-card__body">\
                '+ imageHtml +'\
                <div class="news-card__content">\
                  <div class="news-card__excerpt">'+ excerpt +'</div>\
                  <div class="news-card__date">'+ date +'</div>\
                </div>\
              </div>\
            </a>\
          </div>';
      }
      Promise.all([
        fetch(epNotice, { credentials:'same-origin' }).then(function(r){ return r.json(); }).catch(function(){ return {}; }),
        fetch(epAnn, { credentials:'same-origin' }).then(function(r){ return r.json(); }).catch(function(){ return {}; })
      ]).then(function(arr){
        var a = toArray(arr[0]).map(function(x){ x.__type = 'notice'; return x; });
        var b = toArray(arr[1]).map(function(x){ x.__type = 'announcement'; return x; });
        var m = a.concat(b).sort(function(x,y){
          var dx = new Date((x.created_at||'').replace(' ', 'T')); var dy = new Date((y.created_at||'').replace(' ', 'T'));
          return (dy - dx);
        }).slice(0,8);
        box.querySelector('.swiper-wrapper').innerHTML = m.map(function(it){ return buildSlide(it, it.__type==='notice' ? 'notice' : 'announcement'); }).join('');
        var extPrev = document.querySelector('.section-news-wrapper .news-nav-prev');
        var extNext = document.querySelector('.section-news-wrapper .news-nav-next');
        try {
          new Swiper(box, {
            slidesPerView: 1.2,
            spaceBetween: 12,
            loop: true,
            slidesPerGroup: 1,
            navigation: { nextEl: extNext || box.querySelector('.swiper-button-next'), prevEl: extPrev || box.querySelector('.swiper-button-prev') },
            breakpoints: {
              600: { slidesPerView: 2, spaceBetween: 12 },
              900: { slidesPerView: 3, spaceBetween: 16 },
              1200:{ slidesPerView: 4, spaceBetween: 18 }
            }
          });
        } catch(e) {
          console.error('[news] Swiper init failed:', e);
        }
      });
      })();
    });
  </script>
</section>

<script>
  (function(){
    var els = document.querySelectorAll('.section-slogan-wrapper[data-aos], .section-info-wrapper[data-aos], .section-experience-wrapper[data-aos], .section-news-wrapper[data-aos]');
    if (!els || !els.length) return;
    function activate(el){ el.classList.add('aos-animate'); }
    if ('IntersectionObserver' in window){
      var io = new IntersectionObserver(function(entries){
        entries.forEach(function(e){ if(e.isIntersecting){ activate(e.target); io.unobserve(e.target); } });
      }, { threshold:.15 });
      els.forEach(function(el){ io.observe(el); });
    } else {
      els.forEach(function(el){ activate(el); });
    }
  })();
    // 가시성 트리거(뷰포트 진입 시 초기 활성화)
    (function(){
      var root = document.querySelector('[data-expanding-panels]');
      if (!root) return;
      if ('IntersectionObserver' in window){
        var io = new IntersectionObserver(function(es){ es.forEach(function(e){ if(e.isIntersecting){ root.classList.add('is-ready'); io.unobserve(root); } }); }, { threshold:.15 });
        io.observe(root);
      } else { root.classList.add('is-ready'); }
    })();

  </script>
<?php
// 컨텐츠 버퍼 가져오기
$content = ob_get_clean();

// 레이아웃 포함 (공통 헤더/푸터 + $content)
include __DIR__ . '/layouts/layout.php';
?>
