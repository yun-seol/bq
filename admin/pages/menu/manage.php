<?php
// Admin Menu Manage: port of manager/cms_menu_manager.php
$pageTitle = '메뉴 관리';
$pageSubtitle = '드래그앤드롭으로 메뉴를 구성하고 컨텐츠 편집으로 연결합니다.';

include __DIR__ . '/../../includes/header.php';
?>

<div class="w-full">
  <!-- Header -->
  <div class="bg-white border-b border-gray-200 p-4 md:p-6">
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-xl font-semibold text-gray-900"><?php echo htmlspecialchars($pageTitle); ?></h2>
        <p class="text-sm text-gray-500 mt-1"><?php echo htmlspecialchars($pageSubtitle); ?></p>
      </div>
      <div class="text-xs text-gray-500">사이트 ID: <span id="currentSiteId"><?php echo isset($_COOKIE['site_id']) ? (int)$_COOKIE['site_id'] : 0; ?></span></div>
    </div>
  </div>

  <!-- Stats -->
  <div class="p-4 md:p-6 grid grid-cols-2 md:grid-cols-4 gap-4">
    <div class="bg-white border rounded p-4">
      <div class="text-xs text-gray-500">전체 메뉴</div>
      <div id="stat_total_menus" class="text-2xl font-semibold mt-1">-</div>
    </div>
    <div class="bg-white border rounded p-4">
      <div class="text-xs text-gray-500">전체 페이지</div>
      <div id="stat_total_pages" class="text-2xl font-semibold mt-1">-</div>
    </div>
    <div class="bg-white border rounded p-4">
      <div class="text-xs text-gray-500">게시된 페이지</div>
      <div id="stat_published_pages" class="text-2xl font-semibold mt-1">-</div>
    </div>
    <div class="bg-white border rounded p-4">
      <div class="text-xs text-gray-500">임시저장</div>
      <div id="stat_draft_pages" class="text-2xl font-semibold mt-1">-</div>
    </div>
  </div>

  <!-- Tree -->
  <div class="p-4 md:p-6">
    <!-- 코드 마이그레이션 안내 -->
    <?php include __DIR__ . '/partials/tree.php'; ?>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
  const siteId = parseInt(document.getElementById('currentSiteId').textContent||'0',10)||0;

  function loadStats() {
    const fd = new FormData(); fd.append('action','get_stats'); fd.append('site_id', siteId);
    fetch('/admin/api/cms/cms_menu_api.php', { method:'POST', body: fd })
      .then(r=>r.json())
      .then(res=>{
        if (res.success && res.data) {
          document.getElementById('stat_total_menus').textContent = res.data.total_menus ?? '-';
          document.getElementById('stat_total_pages').textContent = res.data.total_pages ?? '-';
          document.getElementById('stat_published_pages').textContent = res.data.published_pages ?? '-';
          document.getElementById('stat_draft_pages').textContent = res.data.draft_pages ?? '-';
        }
      })
      .catch(()=>{});
  }

  function testAPIConnection(){
    const fd = new FormData(); fd.append('action','test_connection');
    fetch('/admin/api/cms/cms_menu_api.php', { method:'POST', body: fd })
      .then(r=>r.text())
      .then(()=>{ console.log('API 연결 성공'); })
      .catch(err=>{ console.warn('API 연결 실패', err); });
  }

  loadStats();
  setInterval(loadStats, 300000); // 5분 주기
  testAPIConnection();
  // Provide redirect-based editor opener for tree partial
  window.builder_openEditor = function(menuCode, siteId){
    const url = `?page=menu/builder&builder=grapes&code=${encodeURIComponent(menuCode||'')}&site=${encodeURIComponent(siteId||0)}`;
    window.location.href = url;
  };

  // 3자리 코드 마이그레이션 실행
  const migrateBtn = document.getElementById('migrate3Btn');
  if (migrateBtn) {
    migrateBtn.addEventListener('click', function(){
      if (!confirm('모든 CMS 메뉴 코드를 3자리 체계로 변환합니다.\n실행 전 반드시 백업을 권장합니다. 진행하시겠습니까?')) return;
      const fd = new FormData();
      fd.append('action','migrate_codes_3digit');
      fd.append('confirm','YES');
      fetch('/admin/api/cms/cms_menu_api.php', { method:'POST', body: fd })
        .then(r=>r.json())
        .then(res=>{
          if (res && res.success) {
            alert('마이그레이션 완료: ' + (res.updated||0) + '건 처리');
            window.location.reload();
          } else {
            alert((res && res.error) ? res.error : '마이그레이션 실패');
          }
        })
        .catch(()=>alert('서버 오류'));
    });
  }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
