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
            <h2 class="sr-only">개인정보처리방침</h2>
        </header>

    

        <section id="collection" class="legal-section">
            <h3>1. 수집하는 개인정보 항목</h3>
            <p>회원 가입, 문의, 예약 등 서비스 제공을 위해 필요한 최소한의 개인정보를 수집합니다. 예: 이름, 연락처, 이메일, 접속 로그, 쿠키 등.</p>
        </section>

        <section id="use" class="legal-section">
            <h3>2. 개인정보의 이용 목적</h3>
            <ul class="legal-list">
                <li>서비스 제공 및 예약/결제 처리</li>
                <li>고객 문의 응대 및 공지사항 전달</li>
                <li>서비스 개선 및 맞춤형 콘텐츠 제공</li>
                <li>법적 의무 이행 및 분쟁 대응</li>
            </ul>
        </section>

        <section id="retention" class="legal-section">
            <h3>3. 보유 및 이용기간</h3>
            <p>개인정보는 수집 및 이용 목적 달성 시 지체 없이 파기하며, 관련 법령에 따라 일정 기간 보관이 필요한 정보는 해당 기간 동안 안전하게 보관합니다.</p>
        </section>

        <section id="third" class="legal-section">
            <h3>4. 제3자 제공 및 처리위탁</h3>
            <p>원칙적으로 이용자의 동의 없이 제3자에게 제공하지 않으며, 불가피하게 위탁이 필요한 경우 수탁자, 위탁업무, 보유기간 등을 고지하고 필요한 안전조치를 이행합니다.</p>
        </section>

        <section id="rights" class="legal-section">
            <h3>5. 이용자 및 법정대리인의 권리</h3>
            <p>이용자는 언제든지 자신의 개인정보 열람, 정정, 삭제, 처리정지를 요청할 수 있으며, 회사는 법정 기한 내 지체 없이 조치합니다.</p>
        </section>

        <section id="security" class="legal-section">
            <h3>6. 안전성 확보 조치</h3>
            <ul class="legal-list">
                <li>관리적 조치: 내부관리계획 수립·시행, 임직원 교육 등</li>
                <li>기술적 조치: 접근권한 관리, 암호화, 접근통제, 보안 프로그램 설치</li>
                <li>물리적 조치: 전산실·자료보관실 접근통제</li>
            </ul>
        </section>

        <section id="contact" class="legal-section">
            <h3>7. 개인정보 보호책임자 및 연락처</h3>
            <ul class="legal-list">
                <li>이메일: master@phsisul.kr</li>
                <li>전화: 054-000-0000 (평일 09:00~18:00)</li>
            </ul>
        </section>

        <section id="effective" class="legal-section">
            <h3>8. 시행일</h3>
            <p>본 개인정보처리방침은 게시일로부터 시행됩니다.</p>
        </section>
    </article>
</div>

<?php
// 컨텐츠 버퍼 가져오기
$content = ob_get_clean();

// 레이아웃 포함 (공통 헤더/푸터 + $content)
include __DIR__ . '/../../layouts/layout.php';
?>
