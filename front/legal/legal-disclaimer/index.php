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
            <h2 class="sr-only">법적고지</h2>
        </header>

        <nav class="legal-article__toc" aria-label="본문 목차">
            <h3>목차</h3>
            <ol>
                <li><a href="#responsibility">1. 책임의 한계</a></li>
                <li><a href="#external">2. 외부 링크</a></li>
                <li><a href="#accuracy">3. 정보의 정확성</a></li>
                <li><a href="#changes">4. 고지 변경</a></li>
                <li><a href="#contact">5. 문의처</a></li>
            </ol>
        </nav>

        <section id="responsibility" class="legal-section">
            <h3>1. 책임의 한계</h3>
            <p>본 사이트에서 제공하는 정보 및 자료는 일반적 안내를 위한 것이며, 이를 이용함으로써 발생하는 직접적·간접적 손해에 대해 법률이 허용하는 범위 내에서 책임을 지지 않습니다.</p>
        </section>

        <section id="external" class="legal-section">
            <h3>2. 외부 링크</h3>
            <p>본 사이트는 편의를 위해 외부 사이트 링크를 제공할 수 있으며, 외부 사이트의 내용에 대해서는 통제 권한이 없으며 책임을 지지 않습니다.</p>
        </section>

        <section id="accuracy" class="legal-section">
            <h3>3. 정보의 정확성</h3>
            <p>최신성과 정확성 유지를 위해 노력하나, 일부 정보는 사전 고지 없이 변경되거나 지연될 수 있습니다.</p>
        </section>

        <section id="changes" class="legal-section">
            <h3>4. 고지 변경</h3>
            <p>법적고지의 내용은 사전 고지 없이 변경될 수 있으며, 변경 사항은 게시 즉시 효력이 발생합니다.</p>
        </section>

        <section id="contact" class="legal-section">
            <h3>5. 문의처</h3>
            <ul class="legal-list">
                <li>이메일: legal@example.com</li>
                <li>전화: 02-000-0003 (평일 09:00~18:00)</li>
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
