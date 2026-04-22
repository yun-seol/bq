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
            <h2 class="sr-only">정보공개 안내</h2>
        </header>

        <nav class="legal-article__toc" aria-label="본문 목차">
            <h3>목차</h3>
            <ol>
                <li><a href="#basis">1. 법적 근거</a></li>
                <li><a href="#scope">2. 공개 대상 정보</a></li>
                <li><a href="#method">3. 공개 방법</a></li>
                <li><a href="#request">4. 청구 절차</a></li>
                <li><a href="#contact">5. 문의처</a></li>
            </ol>
        </nav>

        <section id="basis" class="legal-section">
            <h3>1. 법적 근거</h3>
            <p>본 기관의 정보공개는 관련 법령에 따라 투명한 경영과 국민의 알 권리 보장을 목적으로 합니다.</p>
        </section>

        <section id="scope" class="legal-section">
            <h3>2. 공개 대상 정보</h3>
            <ul class="legal-list">
                <li>기관의 조직 및 기능에 관한 사항</li>
                <li>예산·결산 등 재정 정보</li>
                <li>사업 현황 및 성과</li>
                <li>계약 및 입찰 정보(관련 법령이 허용하는 범위)</li>
            </ul>
        </section>

        <section id="method" class="legal-section">
            <h3>3. 공개 방법</h3>
            <p>사전 공개, 홈페이지 게시, 정보공개 청구 등 다양한 방식으로 제공되며, 비공개 대상 정보는 관련 법령에 따라 제한될 수 있습니다.</p>
        </section>

        <section id="request" class="legal-section">
            <h3>4. 청구 절차</h3>
            <ol class="legal-list">
                <li>청구서 제출: 온라인 또는 오프라인</li>
                <li>검토 및 처리: 법정 기한 내 통지</li>
                <li>열람/사본 교부: 수수료 부과 가능</li>
            </ol>
        </section>

        <section id="contact" class="legal-section">
            <h3>5. 문의처</h3>
            <ul class="legal-list">
                <li>이메일: disclosure@example.com</li>
                <li>전화: 02-000-0002 (평일 09:00~18:00)</li>
            </ul>
        </section>
    </article>
</div>

<?php
// 컨텐츠 버퍼 가져오기
$content = ob_get_clean();

// 레이아웃 포함 (공통 헤더/푸터 + $content)
include __DIR__ . '/layouts/layout.php';
?>
