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
    <h5 class="page-top-content">열대 식물의 생생한 전시부터 방문객의 편안한 휴식까지, 모든 것을 갖춘 복합 휴식 공간</h5>
        <div class="content-grid">
                
            <main class="main-content">
                <div class="facility-photos-fullwidth">
                    <div class="facility-photos blog-list">

                        <article class="blog-card">
                          <div class="blog-card__img"><img src="/assets/images/facitiles_img_a.png" alt="환호 공원 식물원"></div>
                          <div class="blog-card__body">
                            <h5 class="blog-card__title">환호 공원 식물원</h5>
                            <p class="blog-card__excerpt">환호공원 식물원은 지중해와 열대·아열대 식물이 어우러진 공간에서 자연과 사람이 만나 새로운 문화를 나누는 특별한 경험을 선사합니다.</p>
                          </div>
                        </article>

                        <article class="blog-card">
                          <div class="blog-card__img"><img src="/assets/images/facitiles_img_b.png" alt="환호 공원 식물원"></div>
                          <div class="blog-card__body">
                            <h5 class="blog-card__title">휴식 · 산책 공간</h5>
                            <p class="blog-card__excerpt">식물원, 하늘연못, 책읽는숲, 순환데크 등. 숲과 책과 물이 흐르고, 아이들의 웃음이 넘치는 이곳은 시민의 일상과 숨결이 깃든 공간 입니다.</p>
                          </div>
                        </article>

                    </div>
                </div>  
                 
               
               
            </main>
        </div>
    </div>
</div>

<?php
// 컨텐츠 버퍼 가져오기
$content = ob_get_clean();

// 레이아웃 포함 (공통 헤더/푸터 + $content)
include __DIR__ . '/../../layouts/layout.php';
?>
