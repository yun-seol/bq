<?php
require_once '../../includes/config.php';
include_once __DIR__ . '/../../includes/header.php';
include_once __DIR__ . '/../../includes/page-hero.php';
// 컨텐츠 버퍼링 시작
ob_start();
?>

<div class="content-section">
    <div class="container">
    <span class="page-top-label">Botanical Garden</span>
    <h4 class="page-top-title">식물원 소개</h4>
    <p class="page-top-subtitle">도심 속 휴식과 배움의 푸른 연결고리</p>
    <h5 class="page-top-content">환호공원 식물원은 푸른 바다와 자연이 어우러진 환호공원 속에 위치하며, 열대와 아열대 식물을 중심으로 한 전시·체험 공간입니다. <br/> 시민과 방문객 모두에게 특별한 경험, 편안한 휴식, 그리고 체험의 기회를 제공하는 것을 목표로 하며, 한자리에서 다채로운 식물을 만나고 자연의 소중함을 나눌 수 있는 명소로 자리매김하고 있습니다.<br/> 포항시시설관리공단이 시민과 함께하는 식물 문화를 만들기 위해 최선을 다하고 있습니다.</h5>
    <div class="page-top-image">
        <img src="/admin/uploads/board/images/20250925/2_68d5cae2dd7f1.jpg" alt="">
    </div>
        <div class="content-grid">
            
            <main class="main-content">

                <div class="content-text reveal-up gap-2">
                    <div class="about_image">
                        <img src="" alt="">
                    </div>
                    <div class="">
                        <h3 class="content-subtitle">자연 속에서 만나는 특별한 경험</h3>
                        <p>푸른 바다와 자연이 어우러진 환호공원 속, 환호공원식물원은 열대와 아열대 식물을 중심으로 한 전시·체험 공간입니다. <br/>
                        한자리에서 다채로운 식물을 만나며, 시민과 방문객 모두에게 새로운 즐거움과 자연의 소중함을 전하고자 합니다.</p>
                    </div>
                </div>

                <div class="content-text reveal-up">
                    <div class="about_image">
                        <img src="" alt="">
                    </div>
                    <div class="">
                        <h3 class="content-subtitle"> 머무르고 즐기는 휴식의 공간</h3>
                        <p>식물원은 온실을 비롯해 재배온실, 휴게음식동, 관리동, 주차장 등으로 구성되어 있습니다. <br/>
                        계절마다 변화하는 풍경 속에서 산책과 관람을 즐기고, 가족과 함께 여유로운 시간을 보내실 수 있습니다.</p>
                    </div>
                </div>

                <div class="content-text reveal-up">
                    <div class="about_image">
                        <img src="" alt="">
                    </div>
                    <div class="">
                        <h3 class="content-subtitle"> 모두에게 열린 체험의 장</h3>  
                        <p>아이들에게는 신비롭고 재미있는 탐험의 기회를, 어르신들에게는 편안한 휴식을 제공합니다. <br/>
                        남녀노소 누구나 참여할 수 있는 다양한 체험과 프로그램을 운영하여, 세대가 함께 어울리는 배움의 공간으로 자리매김하겠습니다.</p>
                    </div>
                </div>

                <div class="conte   nt-text reveal-up">
                    <div class="about_image">
                        <img src="" alt="">
                    </div>
                    <div class="">
                        <h3 class="content-subtitle"> 시민과 함께하는 식물문화 공간</h3>
                        <p>포항시시설관리공단은 환호공원식물원이 시민에게 사랑받는 휴식·체험 명소로 자리 잡을 수 있도록 최선을 다하겠습니다.</p>
                    </div>
                </div>
                <!-- 운영 목표 섹션 제거 -->

             

                <!-- GSAP for animations -->
                <script src="https://cdn.jsdelivr.net/npm/gsap@3/dist/gsap.min.js"></script>
                <script>
                  (function(){
                    function ready(fn){ if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn); else fn(); }
                    ready(function(){
                      try {
                        var cards = document.querySelectorAll('.facility-photos .photo-card');
                        if (!cards.length || !window.gsap) return;

                        var io = 'IntersectionObserver' in window ? new IntersectionObserver(function(entries){
                          entries.forEach(function(entry){ if (!entry.isIntersecting) return; animateCard(entry.target); io.unobserve(entry.target); });
                        }, { threshold: 0.15 }) : null;

                        cards.forEach(function(card){ if (io) io.observe(card); else animateCard(card); });

                        function animateCard(card){
                          var box = card.querySelector('.ph-img');
                          var img = card.querySelector('.ph-img > img');
                          var cap = card.querySelector('.ph-caption');

                          var targetW = box.clientWidth;
                          var targetH = box.clientHeight;
                          if (targetH === 0) { targetH = Math.round(targetW * 0.625); }

                          gsap.set(box, { width: targetW, height: targetH });
                          gsap.set(box, { width: 400, height: 300, boxShadow: '0 10px 24px rgba(0,0,0,0.12)', borderRadius: 12 });
                          if (img) gsap.set(img, { scale: 1.05, opacity: 0.0 });

                          var tl = gsap.timeline();
                          tl.to(box, { width: targetW, height: targetH, duration: 1.2, ease: 'power3.out' })
                            .to(box, { boxShadow: '0 2px 10px rgba(0,0,0,0.06)', duration: 0.6, ease: 'power2.out' }, '-=0.6');
                          if (img) {
                            tl.to(img, { opacity: 1, duration: 0.4, ease: 'power2.out' }, '-=0.8')
                              .to(img, { scale: 1, duration: 1.0, ease: 'power3.out' }, '-=0.6');
                          }
                          if (cap) { gsap.fromTo(cap, { y: 18, opacity: 0 }, { y: 0, opacity: 1, duration: 0.8, ease: 'power2.out', delay: 0.2 }); }
                        }
                      } catch(e) { /* no-op */ }
                    });
                  })();
                </script>
            </main>


        </div>
    </div>
</div>
<script>
  (function(){
    try {
      var initReveal = function(){
        var ups = document.querySelectorAll('.reveal-up');
        var lines = document.querySelectorAll('.reveal-line');
        if ('IntersectionObserver' in window) {
          var ioUp = new IntersectionObserver(function(es){ es.forEach(function(e){ if (e.isIntersecting){ e.target.classList.add('is-in'); ioUp.unobserve(e.target); } }); }, { threshold: .12 });
          ups.forEach(function(el){ ioUp.observe(el); });
          var ioLine = new IntersectionObserver(function(es){ es.forEach(function(e){ if (e.isIntersecting){ e.target.classList.add('is-in'); ioLine.unobserve(e.target); } }); }, { threshold: .12 });
          lines.forEach(function(el){ ioLine.observe(el); });
        } else {
          ups.forEach(function(el){ el.classList.add('is-in'); });
          lines.forEach(function(el){ el.classList.add('is-in'); });
        }
      };
      if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initReveal);
      else initReveal();
    } catch(e) {}
  })();
</script>

<?php
// 컨텐츠 버퍼 가져오기
$content = ob_get_clean();

// 레이아웃 포함 (공통 헤더/푸터 + $content)
include __DIR__ . '/../../layouts/layout.php';
?>