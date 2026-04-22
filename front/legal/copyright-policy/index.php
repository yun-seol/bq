<?php
require_once '../../includes/config.php';
include_once __DIR__ . '/../../includes/header.php';
include_once __DIR__ . '/../../includes/page-hero.php';
// 컨텐츠 버퍼링 시작
ob_start();
?>
<div class="container">
    <article class="legal-article" role="article">
        <header class="legal-article__header">
            <h2 class="sr-only">저작권 정책</h2>
        </header>


        <section id="ownership" class="legal-section">
            <h3>1. 저작권 소유</h3>
            <p>본 사이트에 게시된 텍스트, 이미지, 영상, 그래픽, UI 등 모든 콘텐츠의 저작권은 도시 식물원 또는 정당한 권리자에게 있습니다.</p>
        </section>

        <section id="use" class="legal-section">
            <h3>2. 이용 허용 범위</h3>
            <ul class="legal-list">
                <li>순수한 비상업적 목적의 개인적 이용은 출처를 명시하는 한도에서 허용됩니다.</li>
                <li>언론/교육 목적의 인용은 공정 이용 범위 내에서 가능합니다.</li>
                <li>재배포, 2차 저작물 작성, 상업적 이용 시 사전 서면 승인이 필요합니다.</li>
            </ul>
        </section>

        <section id="prohibited" class="legal-section">
            <h3>3. 금지 사항</h3>
            <ul class="legal-list">
                <li>무단 복제, 배포, 전송, 전시, 공연, 게시</li>
                <li>워터마크/저작권 고지 제거 및 변조</li>
                <li>상업적 목적의 무단 사용</li>
            </ul>
        </section>

        <section id="report" class="legal-section">
            <h3>4. 침해 신고</h3>
            <p>저작권 침해가 의심되는 콘텐츠를 발견하신 경우, 증빙 자료와 함께 아래 연락처로 신고해 주시기 바랍니다. 신속히 확인 후 필요한 조치를 취하겠습니다.</p>
        </section>

        <section id="contact" class="legal-section">
            <h3>5. 문의처</h3>
            <ul class="legal-list">
                <li>이메일: phsisul9700@gmail.com</li>
                <li>전화: 054-280-9700 (평일 09:00~18:00)</li>
            </ul>
        </section>
    </article>
</div>
<?php
// 컨텐츠 버퍼 가져오기
$content = ob_get_clean();

// 레이아웃 포함 (공통 헤더/푸터 + $content)
include __DIR__ . '/../../layouts/layout.php';
?>
