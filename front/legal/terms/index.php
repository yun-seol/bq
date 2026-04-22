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

       

        <section id="chapter1" class="legal-section">
            <h2>제1장</h2>
            <h3>제1조(목적)</h3>
            <p>이 약관은 포항시시설관리공단이 제공하는 홈페이지구축서비스(이하 "서비스"라 한다)의 이용 및 절차에 관한 사항을 규정함을 목적으로 합니다.</p>
        </section>

        <section id="article2" class="legal-section">
            <h3>제2조(정의)</h3>
            <div class="message">약관에서 사용하는 용어의 정의는 다음 각호와 같습니다.</div>
            <ul class="legal-list">
                <li>1. 회원 : 이용자 아이디를 부여받은 자</li>
                <li>2. ID : 포항시시설관리공단이 승인하는 문자 또는 숫자의 조합</li>
                <li>3. 비밀번호 : 비밀 보호를 위해 회원 자신이 설정한 문자, 숫자의 조합</li>
            </ul>
        </section>

        <section id="article3" class="legal-section">
            <h3>제3조(효력의 발생과 변경)</h3>
            <p>① 이 약관의 내용은 포항시시설관리공단 홈페이지 화면에 게시하거나 기타의 방법으로 공지함으로써 효력이 발생됩니다.</p>
            <p>② 포항시시설관리공단은 이 약관을 변경할 수 있으며, 변경된 약관은 이용자에게 공지함으로써 효력이 발생됩니다.</p>
        </section>

        <section id="article4" class="legal-section">
            <h3>제4조(준용규정)</h3>
            <p>이 약관에 명시되지 않은 사항은 관련법령의 규정 및 포항시시설관리공단 인터넷시스템설치및운영조례에 따릅니다.</p>
        </section>

        <!-- 제2장 서비스 이용계약 -->
        <section id="chapter2" class="legal-section">
            <h2>제2장 서비스 이용계약</h2>
        </section>

        <section id="article5" class="legal-section">
            <h3>제5조(이용계약의 성립)</h3>
            <p>이용계약은 이용자의 이용신청에 대한 포항시시설관리공단의 승낙과 이용자의 약관 내용에 대한 동의로 성립됩니다.</p>
        </section>

        <section id="article6" class="legal-section">
            <h3>제6조(이용신청)</h3>
            <p>이용신청은 인터넷을 통하여 이용자가 포항시시설관리공단에서 정한 가입신청서에 기록하여 신청할 수 있습니다.</p>
        </section>

        <section id="article7" class="legal-section">
            <h3>제7조(이용신청의 승낙)</h3>
            <p>① 회원이 신청서의 모든 사항을 정확히 기재하여 이용신청을 하였을 경우에 승낙합니다.</p>
            <p>② 다음 각호의 1에 해당하는 경우에는 이용 승낙을 하지 않을 수 있습니다.</p>
            <ul class="legal-list">
                <li>1. 현재 거주지가 포항시시설관리공단이 아닌 경우</li>
                <li>2. 포항시시설관리공단의 관할구역내에 사무소를 두지 않은 기업체·법인 및 단체인 경우</li>
                <li>3. 이용신청의 내용을 허위로 기재한 경우</li>
                <li>4. 다른 사람의 명의를 사용하여 신청한 경우</li>
                <li>5. 기타 이용신청 요건에 미비 되었을 때</li>
            </ul>
        </section>

        <!-- 제3장 계약당사자의 의무 -->
        <section id="chapter3" class="legal-section">
            <h2>제3장 계약당사자의 의무</h2>
        </section>

        <section id="article9" class="legal-section">
            <h3>제9조(포항시시설관리공단의 의무)</h3>
            <p>포항시시설관리공단은 서비스 제공과 관련해서 알고 있는 회원의 신상 정보를 본인의 승낙 없이 제3자에게 누설·배포하지 않습니다. 단, 법률의 규정에 의해 국가기관의 요구가 있는 경우, 범죄에 대한 수사상의 목적이 있거나 또는 기타 관계법령에서 정한 절차에 의한 요청이 있을 경우에는 그러하지 않습니다.</p>
        </section>

        <section id="article10" class="legal-section">
            <h3>제10조(회원의 의무)</h3>
            <p>① 회원은 서비스를 이용할 때 다음 각호의 행위를 하지 않아야 합니다.</p>
            <ul class="legal-list">
                <li>1. 다른 회원의 ID를 부정하게 사용하는 행위</li>
                <li>2. 허위로 가입 신청을 한 경우</li>
                <li>3. 서비스 운영을 고의로 방해한 경우</li>
                <li>4. 같은 사용자가 다른 ID로 이중 등록을 한 경우</li>
                <li>5. 타인의 명예를 손상시키거나 불이익을 주는 행위를 한 경우</li>
                <li>6. 스팸성 다량의 정보를 전송하거나, 바이러스 프로그램 등을 유포하는 경우</li>
                <li>7. 서비스에서 얻은 정보를 복제, 출판 또는 제3자에게 제공하는 행위</li>
                <li>8. 포항시시설관리공단의 저작권, 제3자의 저작권 등 기타 권리를 침해하는 행위</li>
                <li>9. 공공질서 및 미풍양속에 위반되는 내용을 유포하는 행위</li>
                <li>10. 범죄와 결부된다고 판단되는 행위</li>
                <li>11. 포항시시설관리공단 인터넷시스템설치및운영에관한조례 위반행위</li>
                <li>12. 기타 관계법령에 위반되는 행위</li>
            </ul>
        </section>

        <!-- 제4장 서비스 이용 및 결과 서비스 -->
        <section id="chapter4" class="legal-section">
            <h2>제4장 서비스 이용 및 결과 서비스</h2>
        </section>

        <section id="article11" class="legal-section">
            <h3>제11조(회원 홈페이지에 관한 의무)</h3>
            <p>① 회원은 필요에 따라 자신의 홈페이지, 게시판, 방명록, 등록자료 유지보수에 대한 관리책임을 갖습니다.</p>
            <p>② 회원은 포항시시설관리공단에서 제공하는 자료를 임의로 삭제, 변경할 수 없습니다.</p>
            <p>③ 회원은 자신의 홈페이지에 공공질서 및 미풍양속에 위반되는 내용물이나 제3자의 저작권 등 기타권리를 침해하는 내용물을 등록하는 행위를 하지 않아야 합니다. 만약 이와같은 내용물을 게재하였을때 발생하는 결과에 대한 모든 책임은 회원에게 있습니다.</p>
            <p>④ 회원은 자신의 책임하에 개설한 홈페이지를 백업 등 여러가지 방법으로 본인이 관리하여야 합니다.</p>
        </section>

        <section id="article12" class="legal-section">
            <h3>제12조(회원의 게시물 관리 및 삭제)</h3>
            <p>효율적인 서비스 운영을 위하여 회원의 시스템의 자원, 메시지크기, 보관일수 등을 제한할 수 있으며 등록하는 내용이 제10조 1항 각 호에 해당하는 경우에는 사전 통지없이 삭제할 수 있습니다.</p>
        </section>

        <section id="article13" class="legal-section">
            <h3>제13조(게시물의 저작권)</h3>
            <p>게시물의 저작권에 대한 책임은 게시자 본인에게 있으며 회원은 서비스를 이용하여 얻은 정보를 가공, 판매하는 행위 등 서비스에 게재된 자료를 상업적으로 사용할 수 없습니다.</p>
        </section>

        <section id="article14" class="legal-section">
            <h3>제14조(서비스 이용시간)</h3>
            <p>서비스의 이용은 업무상 또는 기술상 특별한 지장이 없는 한 연중무휴 1일 24시간을 원칙으로 합니다. 다만 정기 점검 등의 사유 발생시는 그러하지 않습니다.</p>
        </section>

        <section id="article15" class="legal-section">
            <h3>제15조(서비스 이용 책임)</h3>
            <p>서비스를 이용하여 해킹, 음란사이트 링크, 상용S/W 불법배포 등의 행위를 하여서는 아니되며 이를 위반함으로 인해 발생한 영업활동의 결과 및 손실, 관계기관에 의한 법적 조치 등에 관하여는 포항시시설관리공단은 책임을 지지 않습니다.</p>
        </section>

        <section id="article16" class="legal-section">
            <h3>제16조(서비스 제공의 중지)</h3>
            <p>다음 각호의 1에 해당하는 경우에는 서비스 제공을 중지할 수 있습니다.</p>
            <ul class="legal-list">
                <li>1. 서비스용 설비의 보수 등 공사로 인한 부득이한 경우</li>
                <li>2. 전기통신사업법 등에 규정된 통신사업자가 전기통신 서비스를 중지했을 경우</li>
                <li>3. 시스템 점검이 필요한 경우</li>
                <li>4. 기타 불가항력적 사유가 있는 경우</li>
            </ul>
        </section>

        <section id="article17" class="legal-section">
            <h3>제17조(결과서비스)</h3>
            <p>① 회원은 온라인 민원상담 및 온라인 정보신청에 대한 답변을 포항시시설관리공단으로부터 이동전화의 단문문자서비스(SMS)와 E-mail로 수신 받을 수 있습니다.</p>
        </section>

        <!-- 제5장 계약해지 및 이용제한 -->
        <section id="chapter5" class="legal-section">
            <h2>제5장 계약해지 및 이용제한</h2>
        </section>

        <section id="article18" class="legal-section">
            <h3>제18조(계약해지 및 이용제한)</h3>
            <p>① 회원이 이용계약을 해지하고자 하는 때에는 회원 본인이 인터넷을 통하여 해지신청을 하여야 하며, 포항시시설관리공단에서는 본인 여부를 확인 후 조치합니다.</p>
            <p>② 포항시시설관리공단은 회원이 다음 제10조(회원의 의무)를 위반할 경우에 사전 통지없이 이용계약을 해지하거나 또는 서비스 이용을 중지할 수 있습니다.</p>
        </section>

        <!-- 제6장 면책 -->
        <section id="chapter6" class="legal-section">
            <h2>제6장 면 책</h2>
        </section>

        <section id="article19" class="legal-section">
            <h3>제19조(면책 조항)</h3>
            <p>① 포항시시설관리공단은 회원이 서비스를 이용하여 얻은 정보 및 자료 등에 대하여 책임을 지지 않습니다.</p>
            <p>② 포항시시설관리공단은 회원이 서비스에 게재한 정보, 자료, 사실의 신뢰도, 정확성 등 기타 어떠한 내용에 관하여서도 책임을 지지 않습니다.</p>
        </section>

        <section id="article20" class="legal-section">
            <h3>제20조(분쟁의 해결)</h3>
            <p>서비스 이용으로 발생한 분쟁에 대해 소송이 제기 될 경우 포항시시설관리공단 소재지를 관할하는 법원을 전속 관할법원으로 합니다.</p>
        </section>

        <!-- 부칙 -->
        <section id="supplement" class="legal-section">
            <h2>부칙</h2>
            <h3>제1조(기 가입자에 대한 경과조치)</h3>
            <p>이 약관 시행일전 가입자에 대하여는 이 약관에 의한 승인을 한 것으로 간주한다.</p>
            <h3>제2조(시행일)</h3>
            <p>이 약관은 2025년 10월 01일부터 시행합니다.</p>
        </section>
    </article>
</div>

<?php
// 컨텐츠 버퍼 가져오기
$content = ob_get_clean();

// 레이아웃 포함 (공통 헤더/푸터 + $content)
include __DIR__ . '/../../layouts/layout.php';
?>
