<?php
// 기본 빈 인덱스 템플릿 (관리자에서 자동 복사)
require_once __DIR__ . '/../../../front/includes/config.php';

$page_title = '새 페이지';
$page_description = SITE_DESCRIPTION;

include __DIR__ . '/../../../front/includes/header.php';
?>

<div class="container" style="padding:40px 0;">
    <h1 class="page-title">새 페이지</h1>
    <p>이 페이지는 관리자에서 자동으로 생성되었습니다. 필요한 내용을 편집하세요.</p>
</div>

<?php include __DIR__ . '/../../../front/includes/footer.php'; ?>
