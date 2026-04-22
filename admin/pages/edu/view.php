<?php
$pageTitle = '교육프로그램 상세';
$pageSubtitle = '교육프로그램 내용을 확인합니다.';

require_once __DIR__ . '/../../config/config.php';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
  header('Location: ?page=edu/manage');
  exit;
}
include __DIR__ . '/../../includes/header.php';
?>
<div class="bg-gray-50 py-6">
  <div class="mx-auto max-w-5xl space-y-6">
    <div class="bg-white shadow-sm border border-gray-100 rounded-xl p-6">
      <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
        <div class="space-y-2">
          <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500">
            <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-indigo-50 text-indigo-600">
              <i class="fas fa-hashtag"></i>
              <span>ID <span id="meta_id">-</span></span>
            </span>
            <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-gray-100 text-gray-600">
              <i class="fas fa-clock"></i>
              <span>등록 <span id="created_at">-</span></span>
            </span>
            <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-gray-100 text-gray-600">
              <i class="fas fa-pen"></i>
              <span>수정 <span id="updated_at">-</span></span>
            </span>
          </div>
          <h1 id="title" class="text-2xl font-semibold text-gray-900 tracking-tight">-</h1>
          <p id="summary" class="text-sm text-gray-600 leading-relaxed">-</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <a id="btnApplications" href="#" class="inline-flex items-center gap-2 px-3 py-2 border border-gray-200 text-sm text-gray-600 rounded-lg hover:border-gray-300 hover:text-gray-800">
            <i class="fas fa-users"></i>
            신청자 목록
          </a>
          <a id="btnEdit" href="#" class="inline-flex items-center gap-2 px-3 py-2 bg-indigo-600 text-white text-sm rounded-lg hover:bg-indigo-700">
            <i class="fas fa-edit"></i>
            수정하기
          </a>
          <a href="?page=edu/manage" class="inline-flex items-center gap-2 px-3 py-2 border border-gray-200 text-sm text-gray-600 rounded-lg hover:border-gray-300 hover:text-gray-800">
            <i class="fas fa-list"></i>
            목록으로
          </a>
        </div>
      </div>
    </div>

    <section class="grid grid-cols-1 lg:grid-cols-[1.2fr_1fr] gap-6">
      <article class="bg-white border border-gray-100 rounded-xl shadow-sm p-6 space-y-6">
        <div>
          <h2 class="text-sm font-semibold text-gray-800 uppercase tracking-wider">프로그램 정보</h2>
          <dl class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div class="p-3 rounded-lg bg-gray-50">
              <dt class="text-xs uppercase text-gray-500">대상</dt>
              <dd id="target" class="mt-1 text-gray-900 font-medium">-</dd>
            </div>
            <div class="p-3 rounded-lg bg-gray-50">
              <dt class="text-xs uppercase text-gray-500">접수 기간</dt>
              <dd id="apply_period" class="mt-1 text-gray-900 font-medium">-</dd>
            </div>
            <div class="p-3 rounded-lg bg-gray-50">
              <dt class="text-xs uppercase text-gray-500">운영 기간</dt>
              <dd id="run_period" class="mt-1 text-gray-900 font-medium">-</dd>
            </div>
            <div class="p-3 rounded-lg bg-gray-50">
              <dt class="text-xs uppercase text-gray-500">접수 방법</dt>
              <dd id="apply_method" class="mt-1 text-gray-900 font-medium">-</dd>
            </div>
            <div class="p-3 rounded-lg bg-gray-50">
              <dt class="text-xs uppercase text-gray-500">취소 가능 기간</dt>
              <dd id="cancel_until" class="mt-1 text-gray-900 font-medium">-</dd>
            </div>
          </dl>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="p-4 border border-gray-100 rounded-xl">
            <h3 class="text-xs font-semibold text-gray-500 uppercase">대표 이미지</h3>
            <div id="image_box" class="mt-3 aspect-video bg-gray-50 rounded-lg flex items-center justify-center text-sm text-gray-400 overflow-hidden"></div>
          </div>
          <div class="p-4 border border-gray-100 rounded-xl">
            <h3 class="text-xs font-semibold text-gray-500 uppercase">썸네일</h3>
            <div id="thumb_box" class="mt-3 aspect-square bg-gray-50 rounded-lg flex items-center justify-center text-sm text-gray-400 overflow-hidden"></div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="p-3 rounded-lg bg-gray-50">
            <dt class="text-xs uppercase text-gray-500">장소</dt>
            <dd id="place" class="mt-1 text-gray-900 font-medium">-</dd>
          </div>
          <div class="p-3 rounded-lg bg-gray-50">
            <dt class="text-xs uppercase text-gray-500">이용료</dt>
            <dd id="fee" class="mt-1 text-gray-900 font-medium">-</dd>
          </div>
          <div class="p-3 rounded-lg bg-gray-50">
            <dt class="text-xs uppercase text-gray-500">모집 정원</dt>
            <dd id="capacity" class="mt-1 text-gray-900 font-medium">-</dd>
          </div>
          <div class="p-3 rounded-lg bg-gray-50">
            <dt class="text-xs uppercase text-gray-500">문의 전화</dt>
            <dd id="contact_phone" class="mt-1 text-gray-900 font-medium">-</dd>
          </div>
          <div class="p-3 rounded-lg bg-gray-50 md:col-span-2">
            <dt class="text-xs uppercase text-gray-500">선별 방법</dt>
            <dd id="selection_method" class="mt-1 text-gray-900 font-medium">-</dd>
          </div>
        </div>
      </article>

      <aside class="space-y-6">
        <div class="bg-white border border-gray-100 rounded-xl shadow-sm p-6">
          <h2 class="text-sm font-semibold text-gray-800 uppercase tracking-wider">준비물</h2>
          <p id="materials" class="mt-3 text-sm leading-relaxed text-gray-700">-</p>
        </div>
        <div class="bg-white border border-gray-100 rounded-xl shadow-sm p-6">
          <h2 class="text-sm font-semibold text-gray-800 uppercase tracking-wider">상세 소개</h2>
          <div id="description" class="mt-3 prose prose-sm max-w-none leading-relaxed text-gray-800"></div>
        </div>
      </aside>
    </section>
  </div>
</div>
<script>
const id = <?php echo $id; ?>;
fetch('/admin/api/edu/get.php?id='+id)
  .then(r=>r.json())
  .then(res=>{
    if(!(res && res.success && res.item)){ alert(res.error || '데이터를 찾을 수 없습니다.'); location.href='?page=edu/manage'; return; }
    const item = res.item;
    document.getElementById('title').textContent = item.title || '-';
    document.getElementById('target').textContent = item.target || '-';
    document.getElementById('apply_period').textContent = formatPeriod(item.apply_start, item.apply_end);
    document.getElementById('run_period').textContent = formatPeriod(item.run_start, item.run_end);
    document.getElementById('apply_method').textContent = translateApplyMethod(item.apply_method);
    document.getElementById('cancel_until').textContent = item.cancel_until || '-';
    document.getElementById('place').textContent = item.place || '-';
    document.getElementById('fee').textContent = item.fee || '-';
    document.getElementById('capacity').textContent = item.capacity ? item.capacity + '명' : '-';
    document.getElementById('contact_phone').textContent = item.contact_phone || '-';
    document.getElementById('selection_method').textContent = item.selection_method || '-';
    document.getElementById('summary').textContent = item.summary || '등록된 간략 소개가 없습니다.';
    document.getElementById('materials').textContent = item.materials || '-';
    document.getElementById('description').innerHTML = item.description || ''; 
    document.getElementById('created_at').textContent = item.created_at || '-';
    document.getElementById('updated_at').textContent = item.updated_at || '-';
    document.getElementById('btnEdit').href = '?page=edu/post_edit&id='+id;
    document.getElementById('btnApplications').href = '?page=edu/applications&program_id='+id;
    document.getElementById('meta_id').textContent = item.id || id;
    const imageBox = document.getElementById('image_box');
    imageBox.innerHTML = item.image_url ? `<img src="${item.image_url}" class="w-full h-full object-cover">` : '대표 이미지가 없습니다';
    const thumbBox = document.getElementById('thumb_box');
    thumbBox.innerHTML = item.thumbnail_url ? `<img src="${item.thumbnail_url}" class="w-full h-full object-cover">` : '썸네일이 없습니다';
  }).catch(()=>{ alert('데이터 로딩 중 오류가 발생했습니다.'); location.href='?page=edu/manage'; });

function formatPeriod(a,b){
  if(!a && !b) return '-';
  const s = a ? a : '-';
  const e = b ? b : '-';
  return s + ' ~ ' + e;
}
function translateApplyMethod(v){
  if(v === 'homepage_firstcome') return '홈페이지 신청 (선착순)';
  if(v === 'homepage_lottery') return '홈페이지 신청 (추첨)';
  return '-';
}
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
