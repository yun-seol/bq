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
    <h4 class="page-top-title">주요 시설</h4>
    <p class="page-top-subtitle">자연을 담고 편의를 더한 공간 구성</p>
    <h5 class="page-top-content">열대 식물의 생생한 전시부터 방문객의 편안한 휴식까지, 모든 것을 갖춘 복합 시설 안내</h5>
        <div class="content-grid">
                
            <main class="main-content">
                <div class="facility-photos-fullwidth">
                    <div class="facility-photos">
                        <div class="facility-photos-base">
                            <img src="<?php echo url('/assets/images/CcfHl1733295430.jpg'); ?>" />
                        </div>
                        
                        <div class="image-facilities-pointer point-one" id="point-one">
                            <span class="point-dot" aria-hidden="true"></span>
                        </div>

                        <div class="image-facilities-pointer point-two" id="point-two">
                            <span class="point-dot" aria-hidden="true"></span>
                        </div>

                        <div class="image-facilities-pointer point-three" id="point-three">
                           <span class="point-dot" aria-hidden="true"></span>
                        </div>

                        <div class="image-facilities-pointer point-four" id="point-four">
                            <span class="point-dot" aria-hidden="true"></span>
                        </div>

                        <div class="image-facilities-pointer point-five" id="point-five">
                            <span class="point-dot" aria-hidden="true"></span>
                        </div>  
                    </div>
                </div>  
                <div class="facility-photos modal">
                    <div class="modal-content" id="point-one-content">
                        <h3>온실</h3>
                        <img src="<?php echo url('/assets/images/greenhouse.png'); ?>" alt="" class="modal-img">
                        <p>내용</p>
                        <div class="modal-close"></div>
                    </div>
                </div>  
                <div class="facility-photos modal">
                    <div class="modal-content" id="point-two-content">
                        <h3>재배온실 </h3>
                        <img src="<?php echo url('/assets/images/warmgreenhouse.png'); ?>" alt="" class="modal-img">
                        <p>내용</p>
                        <div class="modal-close"></div>
                    </div>
                </div>  
                <div class="facility-photos modal">
                    <div class="modal-content" id="point-three-content">
                        <h3>휴게음식동</h3>
                        <img src="<?php echo url('/assets/images/restrooms.png'); ?>" alt="" class="modal-img">
                        <p>내용</p>
                        <div class="modal-close"></div>
                    </div>
                </div>  
                <div class="facility-photos modal">
                    <div class="modal-content" id="point-four-content">
                        <h3>관리동</h3>
                        <img src="<?php echo url('/assets/images/controltower.png'); ?>" alt="" class="modal-img">
                        <p>내용</p>
                        <div class="modal-close"></div>
                    </div>
                </div>
                <div class="facility-photos modal">
                    <div class="modal-content" id="point-five-content">
                        <h3>주차장</h3>
                            <img src="<?php echo url('/assets/images/parking.jpg'); ?>" alt="" class="modal-img">
                        <p>내용</p>
                        <div class="modal-close"></div>
                    </div>
                </div>      
               
               
            </main>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
  function openModalByContentId(contentId){
    const content = document.getElementById(contentId);
    if (!content) return;
    const overlay = content.closest('.facility-photos.modal');
    if (!overlay) return;
    overlay.classList.add('is-open');
    const closeBtn = overlay.querySelector('.modal-close');
    const onOverlayClick = (e)=>{ if (e.target === overlay) close(); };
    const onEsc = (e)=>{ if (e.key === 'Escape') close(); };
    function close(){
      // 애니메이션 아웃: is-open 유지 + closing 부여 후 트랜지션 종료 시 닫기
      overlay.classList.add('closing');
      const done = ()=>{
        overlay.classList.remove('is-open','closing');
        overlay.removeEventListener('transitionend', done);
        overlay.removeEventListener('click', onOverlayClick);
        document.removeEventListener('keydown', onEsc);
      };
      overlay.addEventListener('transitionend', done, { once:true });
    }
    if (closeBtn) closeBtn.addEventListener('click', close, { once:true });
    overlay.addEventListener('click', onOverlayClick);
    document.addEventListener('keydown', onEsc);
  }

  const mapping = [
    ['point-one', 'point-one-content'],
    ['point-two', 'point-two-content'],
    ['point-three', 'point-three-content'],
    ['point-four', 'point-four-content'],
    ['point-five', 'point-five-content'],
  ];
  mapping.forEach(([btnId, contentId])=>{
    const btn = document.getElementById(btnId);
    if (btn) btn.addEventListener('click', ()=> openModalByContentId(contentId));
  });

  // 페이드업(아래→위) 스크롤 애니메이션 적용
  const fadeTargets = [
    document.getElementById('facilities'),
    document.querySelector('.facility-photos-base'),
    // 포인터 아이콘에는 애니메이션 적용하지 않음
  ].filter(Boolean);

  fadeTargets.forEach(el=>el.classList.add('fade-up'));
  try{
    const io = new IntersectionObserver((entries)=>{
      entries.forEach(en=>{ if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
    }, { threshold: 0.15 });
    fadeTargets.forEach(el=>io.observe(el));
  }catch(e){
    // Fallback: 즉시 표시
    fadeTargets.forEach(el=>el.classList.add('in'));
  }
});
</script>

<?php
// 컨텐츠 버퍼 가져오기
$content = ob_get_clean();

// 레이아웃 포함 (공통 헤더/푸터 + $content)
include __DIR__ . '/../../layouts/layout.php';
?>
