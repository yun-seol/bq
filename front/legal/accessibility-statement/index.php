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

       
        <section id="overview" class="legal-section">
            <h2>제1장</h2>
            <h3>제1조(목적)</h3>
            <p>이 약관은 포항시시설관리공단이 제공하는 홈페이지구축서비스(이하 "서비스"라 한다)의 이용 및 절차에 관한 사항을 규정함을 목적으로 합니다.</p>

        </section>

        <section id="guidelines" class="legal-section">
            <h3>제2조(정의)</h3>
            <div class="message">약관에서 사용하는 용어의 정의는 다음 각호와 같습니다.</div>
            <ul class="legal-list">
                <li>1. 회원 : 이용자 아이디를 부여받은 자</li>
                <li>2. ID : 포항시시설관리공단이 승인하는 문자 또는 숫자의 조합</li>
                <li>3. 비밀번호 : 비밀 보호를 위해 회원 자신이 설정한 문자, 숫자의 조합</li>
            </ul>
        </section>
        

        <section id="status" class="legal-section">
            <h3>3. 인증 현황</h3>
            <p>도시 식물원 웹사이트는 외부 인증기관의 심사를 통해 웹접근성 품질인증을 획득하였으며, 인증 유효기간 동안 지속적인 모니터링과 개선을 수행합니다.</p>
            <div class="certificate-box" role="group" aria-label="인증 정보">
                <dl class="definition-list">
                    <dt>인증기관</dt>
                    <dd>한국웹접근성인증평가원(예시)</dd>
                    <dt>인증유형</dt>
                    <dd>웹접근성 품질인증</dd>
                    <dt>인증유효기간</dt>
                    <dd>발급일로부터 1년</dd>
                </dl>
            </div>
        </section>

        <section id="improvements" class="legal-section">
            <h3>4. 접근성 개선 노력</h3>
            <ul class="legal-list">
                <li>정기적인 접근성 점검 및 오류 수정</li>
                <li>신규 기능/페이지 출시 전 접근성 사전 검토</li>
                <li>사용자 피드백 접수 및 신속한 대응</li>
                <li>내부 담당자 교육 및 가이드 문서 운영</li>
            </ul>
        </section>

        <section id="contact" class="legal-section">
            <h3>5. 문의처</h3>
            <p>접근성 관련 건의사항이나 개선 요청은 아래로 연락해 주세요.</p>
            <ul class="legal-list">
                <li>이메일: support@example.com</li>
                <li>전화: 02-000-0000 (평일 09:00~18:00)</li>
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
