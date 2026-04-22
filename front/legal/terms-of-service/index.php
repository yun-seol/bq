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
            <h2 class="sr-only">이용약관</h2>
        </header>

        <nav class="legal-article__toc" aria-label="본문 목차">
            <h3>목차</h3>
            <ol>
                <li><a href="#purpose">1. 목적</a></li>
                <li><a href="#definitions">2. 용어의 정의</a></li>
                <li><a href="#membership">3. 회원가입 및 계정</a></li>
                <li><a href="#use">4. 서비스 이용</a></li>
                <li><a href="#fees">5. 요금 및 환불</a></li>
                <li><a href="#prohibited">6. 금지행위</a></li>
                <li><a href="#intellectual">7. 지식재산권</a></li>
                <li><a href="#liability">8. 책임의 제한</a></li>
                <li><a href="#termination">9. 이용계약 해지</a></li>
                <li><a href="#changes">10. 약관 변경</a></li>
                <li><a href="#dispute">11. 준거법 및 분쟁해결</a></li>
                <li><a href="#contact">12. 문의처</a></li>
            </ol>
        </nav>

        <section id="purpose" class="legal-section">
            <h3>1. 목적</h3>
            <p>본 약관은 도시 식물원이 제공하는 서비스 이용과 관련하여 회사와 이용자 간 권리, 의무 및 책임 사항을 규정함을 목적으로 합니다.</p>
        </section>

        <section id="definitions" class="legal-section">
            <h3>2. 용어의 정의</h3>
            <p>본 약관에서 사용하는 용어의 정의는 관련 법령 및 서비스 이용안내에 따릅니다.</p>
        </section>

        <section id="membership" class="legal-section">
            <h3>3. 회원가입 및 계정</h3>
            <ul class="legal-list">
                <li>회원가입은 이용자의 동의와 회사의 승낙으로 성립합니다.</li>
                <li>회원은 계정정보를 정확하게 유지·관리할 책임이 있습니다.</li>
                <li>타인의 정보를 도용한 경우, 서비스 이용이 제한될 수 있습니다.</li>
            </ul>
        </section>

        <section id="use" class="legal-section">
            <h3>4. 서비스 이용</h3>
            <p>서비스 이용시간, 점검 등 상세한 이용 조건은 별도의 안내에 따릅니다.</p>
        </section>

        <section id="fees" class="legal-section">
            <h3>5. 요금 및 환불</h3>
            <p>유료 서비스의 요금, 결제, 환불 정책은 관련 고지 또는 개별 약관에 따릅니다.</p>
        </section>

        <section id="prohibited" class="legal-section">
            <h3>6. 금지행위</h3>
            <ul class="legal-list">
                <li>법령 및 공서양속에 반하는 행위</li>
                <li>타인의 권리를 침해하는 행위</li>
                <li>서비스 정상 운영을 방해하는 행위</li>
            </ul>
        </section>

        <section id="intellectual" class="legal-section">
            <h3>7. 지식재산권</h3>
            <p>서비스와 관련된 저작권 등 지식재산권은 회사 또는 정당한 권리자에게 귀속됩니다.</p>
        </section>

        <section id="liability" class="legal-section">
            <h3>8. 책임의 제한</h3>
            <p>회사는 천재지변, 불가항력, 이용자 귀책 사유로 인한 손해에 대해서는 책임을 지지 않습니다.</p>
        </section>

        <section id="termination" class="legal-section">
            <h3>9. 이용계약 해지</h3>
            <p>이용자는 언제든지 회원 탈퇴를 요청할 수 있으며, 회사는 관련 법령에 따라 지체 없이 처리합니다.</p>
        </section>

        <section id="changes" class="legal-section">
            <h3>10. 약관 변경</h3>
            <p>회사는 필요한 경우 약관을 변경할 수 있으며, 변경 시 사전 고지합니다. 변경 약관은 고지된 날짜부터 효력이 발생합니다.</p>
        </section>

        <section id="dispute" class="legal-section">
            <h3>11. 준거법 및 분쟁해결</h3>
            <p>본 약관은 대한민국 법령을 준거법으로 하며, 분쟁은 관할 법원에 제기합니다.</p>
        </section>

        <section id="contact" class="legal-section">
            <h3>12. 문의처</h3>
            <ul class="legal-list">
                <li>이메일: terms@example.com</li>
                <li>전화: 02-000-0005 (평일 09:00~18:00)</li>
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
