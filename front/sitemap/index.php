<?php
require_once '../../includes/config.php';
include_once __DIR__ . '/../../includes/header.php';
include_once __DIR__ . '/../../includes/page-hero.php';
// 컨텐츠 버퍼링 시작
ob_start();


global $site_navigation;
?>

<div class="section" style="padding: 60px 0;">
  <div class="container">
    <h1 class="title" style="margin-bottom: 24px;">사이트맵</h1>
    <?php if (!empty($site_navigation) && is_array($site_navigation)): ?>
      <ul class="sitemap-list" style="list-style:none; padding:0; margin:0; display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 24px;">
        <?php foreach ($site_navigation as $section_key => $section): ?>
          <li class="sitemap-item" style="border:1px solid #eee; border-radius:8px; padding:16px; background:#fff;">
            <a href="<?php echo url($section['url'] ?? '#'); ?>" class="sitemap-link" style="display:block; font-weight:600; margin-bottom:12px;">
              <?php echo e($section['title'] ?? '메뉴'); ?>
            </a>
            <?php if (!empty($section['children'])): ?>
              <ul class="sitemap-sublist" style="list-style:none; padding-left:0; margin:0; display:flex; flex-direction:column; gap:8px;">
                <?php foreach ($section['children'] as $child_key => $child): ?>
                  <li class="sitemap-subitem">
                    <a href="<?php echo url($child['url'] ?? '#'); ?>" class="sitemap-sublink" style="color:#333;">
                      <?php echo e($child['title'] ?? '하위메뉴'); ?>
                    </a>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p>표시할 메뉴가 없습니다.</p>
    <?php endif; ?>
  </div>
</div>

<?php
// 컨텐츠 버퍼 가져오기
$content = ob_get_clean();

// 레이아웃 포함 (공통 헤더/푸터 + $content)
include __DIR__ . '/../layouts/layout.php';
?>
