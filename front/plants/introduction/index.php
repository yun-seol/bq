<?php
require_once '../../includes/config.php';
include_once __DIR__ . '/../../includes/header.php';
include_once __DIR__ . '/../../includes/page-hero.php';
// 컨텐츠 버퍼링 시작
ob_start();
?>

<div class="content-section">
    <div class="container">
        <div class="content-grid">
            <main class="main-content">
                <?php include __DIR__ . '/_plants_portal.php'; ?>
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
