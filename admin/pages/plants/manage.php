<?php
$pageTitle = '식물도감 관리';
$pageSubtitle = '식물도감 등록/수정/삭제 및 사진/태그 관리';

require_once __DIR__ . '/../../config/config.php';
include __DIR__ . '/../../includes/header.php';
?>
<div class="bg-white shadow rounded-lg p-6">
  <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
    <div>
      <h2 class="text-2xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
      <p class="text-sm text-gray-500">식물 정보를 검색, 조회하고 신규 식물을 등록할 수 있습니다.</p>
    </div>
    <div class="flex gap-2">
      <input id="searchInput" type="text" placeholder="식물명 / 학명 / 영문명 검색" class="border rounded px-3 py-2 text-sm">
      <button id="btnSearch" class="px-3 py-2 bg-gray-100 rounded text-sm">검색</button>
      <a href="?page=plants/post_write" class="px-3 py-2 bg-green-600 text-white rounded text-sm">새 식물 등록</a>
    </div>
  </div>

  <div class="overflow-x-auto">
    <table class="min-w-full text-sm">
      <thead>
        <tr class="border-b bg-gray-50 text-gray-600 uppercase text-xs">
          <th class="px-3 py-2 text-left">ID</th>
          <th class="px-3 py-2 text-left">식물명</th>
          <th class="px-3 py-2 text-left">학명 / 영문명</th>
          <th class="px-3 py-2 text-left">태그</th>
          <th class="px-3 py-2 text-left">등록일</th>
          <th class="px-3 py-2 text-left">조회수</th>
          <th class="px-3 py-2 text-left">관리</th>
        </tr>
      </thead>
      <tbody id="rows">
        <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">데이터를 불러오는 중...</td></tr>
      </tbody>
    </table>
  </div>
  <div id="pager" class="mt-4 text-sm text-gray-600"></div>
</div>
<script>
let currentPage = 1;
function load(page=1){
  currentPage = page;
  const q = document.getElementById('searchInput').value.trim();
  const params = new URLSearchParams({ page, size: 20 });
  if (q) params.append('q', q);
  fetch('/admin/api/plants/list.php?'+params.toString())
    .then(r=>r.json())
    .then(res=>{
      if(!(res && res.success)){ renderEmpty(res.error || '데이터를 불러오지 못했습니다.'); return; }
      renderRows(res.items || []);
      renderPager(res.total || 0, res.page || page, res.size || 20);
    }).catch(()=>renderEmpty('서버 오류가 발생했습니다.'));
}
function renderEmpty(msg){
  document.getElementById('rows').innerHTML = `<tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">${msg}</td></tr>`;
  document.getElementById('pager').textContent = '';
}
function renderRows(items){
  if(!items.length){ renderEmpty('등록된 식물이 없습니다.'); return; }
  document.getElementById('rows').innerHTML = items.map(it=>{
    const tags = (it.tags || '').split(',').filter(Boolean).slice(0,5).map(t=>`<span class="px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs mr-1">${escapeHtml(t.trim())}</span>`).join('');
    return `
    <tr class="border-b hover:bg-gray-50">
      <td class="px-3 py-2">${it.id}</td>
      <td class="px-3 py-2"><a href="?page=plants/view&id=${it.id}" class="text-indigo-600 hover:underline">${escapeHtml(it.korean_name||'')}</a></td>
      <td class="px-3 py-2 text-gray-600">${escapeHtml(it.scientific_name||'')}${it.english_name?`<br><span class='text-xs text-gray-500'>${escapeHtml(it.english_name)}</span>`:''}</td>
      <td class="px-3 py-2">${tags || '-'}</td>
      <td class="px-3 py-2">${it.created_at || '-'}</td>
      <td class="px-3 py-2">${it.views ?? 0}</td>
      <td class="px-3 py-2 flex flex-wrap gap-2">
        <a href="?page=plants/view&id=${it.id}" class="px-2 py-1 text-xs border border-gray-300 rounded">보기</a>
        <a href="?page=plants/post_edit&id=${it.id}" class="px-2 py-1 text-xs bg-yellow-500 text-white rounded">수정</a>
        <button data-id="${it.id}" class="btnDel px-2 py-1 text-xs bg-red-600 text-white rounded">삭제</button>
      </td>
    </tr>`;
  }).join('');
  document.querySelectorAll('.btnDel').forEach(btn=>{
    btn.addEventListener('click', function(){
      const id = this.getAttribute('data-id');
      if(!confirm('삭제하시겠습니까?')) return;
      const fd = new FormData(); fd.append('id', id);
      fetch('/admin/api/plants/delete.php',{method:'POST',body:fd})
        .then(r=>r.json()).then(res=>{
          if(res && res.success){ alert('삭제되었습니다.'); load(currentPage); }
          else { alert(res.error || '삭제 중 오류'); }
        }).catch(()=>alert('삭제 중 서버 오류가 발생했습니다.'));
    });
  });
}
function renderPager(total, page, size){
  if(total <= size){ document.getElementById('pager').textContent = `총 ${total}건`; return; }
  const last = Math.ceil(total/size);
  let html = `<div class="flex items-center gap-2">총 ${total}건`;
  html += `<button class="px-2 py-1 border rounded ${page<=1?'text-gray-400':'text-gray-700'}" ${page<=1?'disabled':''} onclick="load(${page-1})">이전</button>`;
  for(let i=1;i<=last;i++){
    html += `<button class="px-2 py-1 border rounded ${i===page?'bg-indigo-50 border-indigo-500 text-indigo-600':'text-gray-700'}" onclick="load(${i})">${i}</button>`;
  }
  html += `<button class="px-2 py-1 border rounded ${page>=last?'text-gray-400':'text-gray-700'}" ${page>=last?'disabled':''} onclick="load(${page+1})">다음</button>`;
  html += '</div>';
  document.getElementById('pager').innerHTML = html;
}
function escapeHtml(str){
  if(str == null) return '';
  return String(str).replace(/[&<>"']/g, s=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;' }[s]));
}
document.getElementById('btnSearch').addEventListener('click', ()=>load(1));
document.getElementById('searchInput').addEventListener('keydown', e=>{ if(e.key==='Enter'){ e.preventDefault(); load(1); } });
load();
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
