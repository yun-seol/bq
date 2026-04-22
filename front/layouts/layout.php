<?php


// 각 페이지의 컨텐츠가 여기에 들어감
echo $content;
?>
<?php 
// 페이지 하단 유저 참여 위젋은 서브페이지에서만 노출
if (!empty($GLOBALS['PAGE_HAS_HERO'])) {
 // @include __DIR__ . '/../includes/uservote.php';
}

// 공용 푸터 포함 (</body></html> 포함)
include __DIR__ . '/../includes/footer.php';
