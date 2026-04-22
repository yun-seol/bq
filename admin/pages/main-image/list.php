<?php
/**
 * Main Image Management - List
 */

$pageTitle = '메인이미지 관리';
$pageSubtitle = '메인이미지 목록';

include __DIR__ . '/../../includes/header.php';
?>

<div class="bg-gray-50 py-6">
  <div class="mx-auto max-w-6xl space-y-6">
    <section class="bg-white border border-gray-100 rounded-xl shadow-sm p-6">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
          <h2 class="text-2xl font-semibold text-gray-900">메인이미지 관리</h2>
          <p class="text-sm text-gray-500 mt-1">히어로 영역에 노출되는 이미지·영상 콘텐츠를 조회하고 관리합니다.</p>
        </div>
        <a href="?page=main-image/create" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg shadow-sm hover:bg-indigo-700">
          <i class="fas fa-plus"></i>
          새 항목 추가
        </a>
      </div>
    </section>

    <section class="bg-white border border-gray-100 rounded-xl shadow-sm">
      <div class="px-6 pt-6 pb-4 border-b border-gray-100">
        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
          <div class="flex items-center gap-2 text-xs text-gray-500">
            <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-indigo-50 text-indigo-600">
              <i class="fas fa-images"></i>
              전체 메인이미지
            </span>
            <span class="inline-flex items-center gap-1 px-2 py-1 rounded-full bg-gray-100 text-gray-600">
              <i class="fas fa-filter"></i>
              검색 · 필터 기준 설정
            </span>
          </div>
          <div class="flex items-center gap-2 text-xs text-gray-400">
            <i class="fas fa-info-circle"></i>
            검색어, 상태 필터는 실시간으로 목록에 반영됩니다.
          </div>
        </div>
        <div class="mt-4 grid grid-cols-1 md:grid-cols-[minmax(0,1fr)_220px_160px_160px] gap-4">
          <div class="relative">
            <span class="absolute inset-y-0 left-3 flex items-center text-gray-400">
              <i class="fas fa-search"></i>
            </span>
            <input type="text" id="searchInput" class="block w-full rounded-lg border border-gray-200 bg-white pl-10 pr-4 py-2.5 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="제목, 링크 등을 입력해 검색하세요">
          </div>
          <div>
            <select id="activeFilter" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
              <option value="">전체 상태</option>
              <option value="1">활성 항목만</option>
              <option value="0">비활성 항목만</option>
            </select>
          </div>
          <div>
            <select id="positionFilter" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
              <option value="">전체 위치</option>
              <option value="main">main</option>
              <option value="sub">sub</option>
            </select>
          </div>
          <div>
            <input type="number" id="subCodeFilter" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="sub_code">
          </div>
        </div>
      </div>

      <div class="px-6 pb-6">
        <div class="overflow-x-auto border border-gray-100 rounded-xl">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">제목</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">이미지</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">링크</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">위치</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">sub_code</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">기간</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">정렬</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">상태</th>
                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">관리</th>
              </tr>
            </thead>
            <tbody id="miList" class="bg-white divide-y divide-gray-200">
              <tr>
                <td colspan="8" class="px-6 py-6 text-center text-sm text-gray-500">
                  <div class="animate-pulse space-y-3">
                    <div class="h-4 bg-gray-200 rounded w-1/4 mx-auto"></div>
                    <div class="h-4 bg-gray-100 rounded w-1/6 mx-auto"></div>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="mt-4" id="pagination"></div>
      </div>
    </section>
  </div>
</div>

<script>
$(function(){
  loadItems();
  $('#searchInput, #activeFilter, #positionFilter, #subCodeFilter').on('keyup change', loadItems);
  $(document).on('click', '.delete-mi', function(e){
    e.preventDefault();
    const id = $(this).data('id');
    if (!confirm('정말로 삭제하시겠습니까?')) return;
    $.ajax({
      url: mainImageApiUrl(id, 'DELETE'),
      type: 'POST',
      headers: buildAuthHeaders(),
      success: function(res){
        if (res.success) { alert('삭제되었습니다.'); loadItems(); }
        else { alert(res.message || '삭제 중 오류'); }
      },
      error: function(){ alert('서버 오류'); }
    });
  });
});

function buildAuthHeaders(){
  const headers = {};
  headers['X-API-KEY'] = '<?php echo isset($currentUser) && !empty($currentUser->api_key) ? htmlspecialchars($currentUser->api_key, ENT_QUOTES) : '';?>';
  return headers;
}

function mainImageApiUrl(id, methodOverride){
  const params = new URLSearchParams({ resource: 'main-image' });
  if (id !== undefined && id !== null && id !== '') {
    params.set('id', String(id));
  }
  if (methodOverride) {
    params.set('_method', methodOverride);
  }
  return '/admin/api/index.php?' + params.toString();
}

function loadItems(page=1){
  const q = $('#searchInput').val();
  const is_active = $('#activeFilter').val();
  const pos = $('#positionFilter').val();
  const subCode = $('#subCodeFilter').val();
  $.ajax({
    url: mainImageApiUrl(),
    type: 'GET',
    data: { page: page, per_page: 10, q: q, is_active: is_active },
    headers: buildAuthHeaders(),
    success: function(res){
      if (!res.success) {
        $('#miList').html('<tr><td colspan="8" class="px-6 py-4 text-center text-sm text-red-500">'+(res.message||'오류')+'</td></tr>');
        return;
      }
      const payload = res.data || res; // in case of different envelope
      let items = payload.data || payload;
      // client-side 필터
      if (pos) { items = (items||[]).filter(it => (it.position||'') === pos); }
      if (subCode) {
        const subFilter = parseInt(subCode, 10);
        items = (items||[]).filter(it => {
          const v = (it.sub_code===null||it.sub_code===undefined||it.sub_code==='') ? null : parseInt(it.sub_code, 10);
          return v !== null && !Number.isNaN(v) && v === subFilter;
        });
      }
      renderList(items);
      renderPagination(payload.pagination);
    },
    error: function(){
      $('#miList').html('<tr><td colspan="8" class="px-6 py-4 text-center text-sm text-red-500">서버 오류</td></tr>');
    }
  });
}

function renderList(items){
  if (!items || items.length === 0) { $('#miList').html('<tr><td colspan="8" class="px-6 py-4 text-center text-sm text-gray-500">등록된 항목이 없습니다.</td></tr>'); return; }
  let html='';
  items.forEach(function(b){
    const period = (b.start_date||'-') + ' ~ ' + (b.end_date||'-');
    html += `
    <tr class="hover:bg-gray-50">
      <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${b.id}</td>
      <td class="px-6 py-4 text-sm text-gray-900">${escapeHtml(b.title||'')}</td>
      <td class="px-6 py-4 text-sm text-gray-500">${b.image_url ? `<img src="${b.image_url}" class="h-10 rounded"/>` : '-'}</td>
      <td class="px-6 py-4 text-sm text-blue-600">${b.link_url ? `<a href="${b.link_url}" target="_blank">${b.link_url}</a>` : '-'}</td>
      <td class="px-6 py-4 text-sm ${b.position==='sub'?'text-indigo-600':'text-gray-600'}">${b.position||'-'}</td>
      <td class="px-6 py-4 text-sm text-gray-600">${(b.sub_code!=null && b.sub_code!=='' ? b.sub_code : '-')}</td>
      <td class="px-6 py-4 text-sm text-gray-500">${period}</td>
      <td class="px-6 py-4 text-sm text-gray-500">${b.sort_order ?? '-'}</td>
      <td class="px-6 py-4">
        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${b.is_active == 1 ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'}">${b.is_active == 1 ? '활성' : '비활성'}</span>
      </td>
      <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
        <a href="?page=main-image/edit&id=${b.id}" class="text-indigo-600 hover:text-indigo-900 mr-4">수정</a>
        <a href="#" class="text-red-600 hover:text-red-900 delete-mi" data-id="${b.id}">삭제</a>
      </td>
    </tr>`;
  });
  $('#miList').html(html);
}

function renderPagination(p){
  if (!p || p.total <= p.per_page) { $('#pagination').html(''); return; }
  const last = Math.ceil(p.total / p.per_page);
  const curr = p.current_page;
  let html = `
    <div class="flex-1 flex items-center justify-between">
      <div>
        <p class="text-sm text-gray-700">총 <span class="font-medium">${p.total}</span>개</p>
      </div>
      <div class="flex items-center space-x-2">
        <button onclick="loadItems(${curr-1})" ${curr<=1?'disabled':''} class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md ${curr<=1?'bg-gray-100 text-gray-400 cursor-not-allowed':'bg-white text-gray-700 hover:bg-gray-50'}">이전</button>
        <div class="flex space-x-1">`;
  for (let i=1;i<=last;i++){
    html += `<button onclick="loadItems(${i})" class="relative inline-flex items-center px-4 py-2 border ${curr===i?'bg-indigo-50 border-indigo-500 text-indigo-600':'bg-white border-gray-300 text-gray-700 hover:bg-gray-50'} text-sm font-medium">${i}</button>`;
  }
  html += `</div>
        <button onclick="loadItems(${curr+1})" ${curr>=last?'disabled':''} class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md ${curr>=last?'bg-gray-100 text-gray-400 cursor-not-allowed':'bg-white text-gray-700 hover:bg-gray-50'}">다음</button>
      </div>
    </div>`;
  $('#pagination').html(html);
}

function escapeHtml(str){
  if (str == null) return '';
  return String(str).replace(/[&<>"']+/g, function(s){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;'}[s]});
}
</script>

<!-- Add Modal -->
<div id="miModal" class="fixed inset-0 z-50 hidden">
  <div class="absolute inset-0 bg-black bg-opacity-40"></div>
  <div class="relative mx-auto mt-16 w-[92%] max-w-4xl rounded-2xl bg-white shadow-xl">
    <div class="flex items-start justify-between gap-4 px-6 py-4 border-b border-gray-100">
      <div>
        <h3 class="text-xl font-semibold text-gray-900">히어로 항목 추가</h3>
        <p class="text-sm text-gray-500 mt-1">대표 이미지/영상 정보를 입력하고 노출 설정을 완료하세요.</p>
      </div>
      <button id="miClose" class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-gray-200 text-gray-500 hover:text-gray-700">
        <i class="fas fa-times"></i>
      </button>
    </div>

    <div class="px-6 py-6 space-y-6 overflow-y-auto max-h-[80vh]">
      <section class="space-y-4">
        <h4 class="text-sm font-semibold text-gray-800 uppercase tracking-wider">기본 설정</h4>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <label class="text-sm font-medium text-gray-700">위치 선택</label>
            <div class="mt-2 flex flex-wrap items-center gap-3 text-sm text-gray-700">
              <label class="inline-flex items-center gap-2">
                <input type="radio" name="mi_pos" value="main" class="accent-indigo-600" checked>
                <span>main (공통)</span>
              </label>
              <label class="inline-flex items-center gap-2">
                <input type="radio" name="mi_pos" value="sub" class="accent-indigo-600">
                <span>sub (최상위 메뉴)</span>
              </label>
            </div>
          </div>
          <div id="miSubWrap" class="hidden">
            <label class="text-sm font-medium text-gray-700">최상위 메뉴</label>
            <select id="miMenu" class="mt-2 block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"></select>
            <input type="hidden" id="miMenuName" value="">
          </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
          <div>
            <label class="text-sm font-medium text-gray-700">내부 제목 (선택)</label>
            <input type="text" id="miTitle" class="mt-2 block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="리스트에서 구분할 제목">
          </div>
          <div>
            <label class="text-sm font-medium text-gray-700">메인 타이틀</label>
            <input type="text" id="miMainTitle" class="mt-2 block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="히어로 영역 메인 문구">
          </div>
          <div>
            <label class="text-sm font-medium text-gray-700">서브 타이틀</label>
            <input type="text" id="miSubTitle" class="mt-2 block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="보조 설명 문구">
          </div>
        </div>
      </section>

      <section class="space-y-4">
        <h4 class="text-sm font-semibold text-gray-800 uppercase tracking-wider">콘텐츠 유형</h4>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
          <label class="flex items-center gap-3 rounded-lg border border-gray-200 px-4 py-3 hover:border-indigo-300">
            <input type="radio" name="mi_media" value="image" class="accent-indigo-600" checked>
            <div>
              <p class="text-sm font-semibold text-gray-800">이미지</p>
              <p class="text-xs text-gray-500">권장 크기 1200px 이상</p>
            </div>
          </label>
          <label class="flex items-center gap-3 rounded-lg border border-gray-200 px-4 py-3 hover:border-indigo-300">
            <input type="radio" name="mi_media" value="video" class="accent-indigo-600">
            <div>
              <p class="text-sm font-semibold text-gray-800">영상 파일</p>
              <p class="text-xs text-gray-500">MP4 등 업로드 지원</p>
            </div>
          </label>
          <label class="flex items-center gap-3 rounded-lg border border-gray-200 px-4 py-3 hover:border-indigo-300">
            <input type="radio" name="mi_media" value="youtube" class="accent-indigo-600">
            <div>
              <p class="text-sm font-semibold text-gray-800">유튜브 URL</p>
              <p class="text-xs text-gray-500">공유 링크를 입력</p>
            </div>
          </label>
        </div>

        <div id="miImageBox" class="space-y-3">
          <div class="flex flex-col sm:flex-row sm:items-center gap-3">
            <input type="file" id="miFile" accept="image/*" class="hidden">
            <button id="btnPickImg" class="inline-flex items-center gap-2 px-4 py-2 border border-gray-200 rounded-lg text-sm text-gray-700 hover:bg-gray-50">
              <i class="far fa-image"></i>
              이미지 선택
            </button>
            <span id="miFileName" class="text-sm text-gray-500"></span>
          </div>
          <div id="miPreview" class="rounded-lg border border-dashed border-gray-200 bg-gray-50 p-4 text-sm text-gray-400">선택한 이미지를 미리보기로 확인할 수 있습니다.</div>
        </div>

        <div id="miVideoFileBox" class="hidden space-y-3">
          <div class="flex flex-col sm:flex-row sm:items-center gap-3">
            <input type="file" id="miVideoFile" accept="video/*" class="hidden">
            <button id="btnPickVideo" class="inline-flex items-center gap-2 px-4 py-2 border border-gray-200 rounded-lg text-sm text-gray-700 hover:bg-gray-50">
              <i class="fas fa-file-video"></i>
              영상 파일 선택
            </button>
            <span id="miVideoFileName" class="text-sm text-gray-500"></span>
          </div>
          <div id="miVideoPreview" class="rounded-lg border border-dashed border-gray-200 bg-gray-50 p-4 text-sm text-gray-500"></div>
        </div>

        <div id="miYoutubeBox" class="hidden">
          <label class="text-sm font-medium text-gray-700">유튜브 URL</label>
          <input type="text" id="miYoutubeUrl" class="mt-2 block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="https://www.youtube.com/watch?v=...">
        </div>
      </section>

      <section class="space-y-4">
        <h4 class="text-sm font-semibold text-gray-800 uppercase tracking-wider">노출 설정</h4>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div>
            <label class="text-sm font-medium text-gray-700">정렬</label>
            <input type="number" id="miSort" class="mt-2 block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" value="0">
          </div>
          <div>
            <label class="text-sm font-medium text-gray-700">상태</label>
            <select id="miActive" class="mt-2 block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
              <option value="1">활성</option>
              <option value="0">비활성</option>
            </select>
          </div>
          <div>
            <label class="text-sm font-medium text-gray-700">링크 URL (선택)</label>
            <input type="text" id="miLink" class="mt-2 block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="https:// 또는 내부 경로">
          </div>
        </div>
      </section>

      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between pt-2">
        <p class="text-xs text-gray-400">등록 후 즉시 목록에서 확인할 수 있으며, 썸네일 이미지는 자동으로 적용됩니다.</p>
        <div class="flex gap-2">
          <button id="miSave" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700">
            <i class="fas fa-save"></i>
            등록하기
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Modal helpers
const modal = {
  el: document.getElementById('miModal'),
  open(){ document.body.classList.add('overflow-hidden'); this.el.classList.remove('hidden'); },
  close(){ document.body.classList.remove('overflow-hidden'); this.el.classList.add('hidden'); resetModal(); }
};

document.getElementById('btnOpenAdd').addEventListener('click', ()=>{ modal.open(); });
document.getElementById('miClose').addEventListener('click', ()=>modal.close());
document.querySelector('#miModal .bg-black').addEventListener('click', ()=>modal.close());

// Position switch
document.querySelectorAll('input[name="mi_pos"]').forEach(r=>{
  r.addEventListener('change', ()=>{
    document.getElementById('miSubWrap').classList.toggle('hidden', r.value!=='sub' || !r.checked);
    if (r.value==='sub' && r.checked) loadTopMenus();
  });
});

// Media switch
document.querySelectorAll('input[name="mi_media"]').forEach(r=>{
  r.addEventListener('change', ()=>{
    const sel = document.querySelector('input[name="mi_media"]:checked').value;
    document.getElementById('miImageBox').classList.toggle('hidden', sel!=='image');
    document.getElementById('miVideoFileBox').classList.toggle('hidden', sel!=='video');
    document.getElementById('miYoutubeBox').classList.toggle('hidden', sel!=='youtube');
  });
});

// File pick
document.getElementById('btnPickImg').addEventListener('click', (e)=>{ e.preventDefault(); document.getElementById('miFile').click(); });
document.getElementById('miFile').addEventListener('change', (e)=>{
  const f = e.target.files && e.target.files[0];
  document.getElementById('miFileName').textContent = f ? f.name : '';
  const prev = document.getElementById('miPreview');
  prev.innerHTML = '';
  if (f) {
    const url = URL.createObjectURL(f);
    prev.innerHTML = `<img src="${url}" class="h-32 rounded object-cover">`;
  }
});

// Video file pick
document.getElementById('btnPickVideo').addEventListener('click', (e)=>{ e.preventDefault(); document.getElementById('miVideoFile').click(); });
document.getElementById('miVideoFile').addEventListener('change', (e)=>{
  const f = e.target.files && e.target.files[0];
  document.getElementById('miVideoFileName').textContent = f ? f.name : '';
  const box = document.getElementById('miVideoPreview');
  box.textContent = f ? '선택됨: ' + f.name : '';
});

function resetModal(){
  document.querySelector('input[name="mi_pos"][value="main"]').checked = true;
  document.getElementById('miSubWrap').classList.add('hidden');
  document.getElementById('miMenu').innerHTML = '';
  document.getElementById('miMenuName').value = '';
  document.getElementById('miTitle').value='';
  document.getElementById('miMainTitle').value='';
  document.getElementById('miSubTitle').value='';
  document.querySelector('input[name="mi_media"][value="image"]').checked = true;
  document.getElementById('miImageBox').classList.remove('hidden');
  document.getElementById('miVideoFileBox').classList.add('hidden');
  document.getElementById('miYoutubeBox').classList.add('hidden');
  document.getElementById('miFile').value='';
  document.getElementById('miFileName').textContent='';
  document.getElementById('miPreview').innerHTML='';
  document.getElementById('miVideoFile').value='';
  document.getElementById('miVideoFileName').textContent='';
  document.getElementById('miVideoPreview').textContent='';
  document.getElementById('miYoutubeUrl').value='';
  document.getElementById('miSort').value='0';
  document.getElementById('miActive').value='1';
  document.getElementById('miLink').value='';
}

function loadTopMenus(){
  const sel = document.getElementById('miMenu');
  sel.innerHTML = '<option value="">불러오는 중...</option>';
  fetch('/admin/api/menu/top_levels.php')
    .then(r=>r.json())
    .then(j=>{
      if(!(j&&j.success)){ sel.innerHTML='<option value="">목록 불러오기 실패</option>'; return; }
      sel.innerHTML = '<option value="">선택하세요</option>' + (j.items||[]).map(it=>`<option value="${it.mn_code}" data-name="${(it.mn_name||'').replace(/\"/g,'\\"')}">${it.mn_name} (${it.mn_code})</option>`).join('');
      sel.onchange = function(){ const o=this.options[this.selectedIndex]; document.getElementById('miMenuName').value = o ? (o.getAttribute('data-name')||'') : ''; };
    }).catch(()=>{ sel.innerHTML='<option value="">서버 오류</option>'; });
}

async function getMediaPayload(){
  const media = document.querySelector('input[name="mi_media"]:checked').value;
  if (media === 'image'){
    const file = document.getElementById('miFile').files[0];
    if (!file) { alert('이미지 파일을 선택하세요.'); throw new Error('no-file'); }
    const fd = new FormData(); fd.append('file', file);
    const r = await fetch('/admin/api/board/upload.php', { method:'POST', body: fd });
    const j = await r.json();
    if (!(j && j.success && j.file && j.file.url)) { alert(j && j.error ? j.error : '업로드 실패'); throw new Error('upload-failed'); }
    return { media_type:'image', image_url: j.file.url, video_url:null };
  } else if (media === 'video'){
    const file = document.getElementById('miVideoFile').files[0];
    if (!file) { alert('영상 파일을 선택하세요.'); throw new Error('no-file'); }
    const fd = new FormData(); fd.append('file', file);
    const r = await fetch('/admin/api/board/upload.php', { method:'POST', body: fd });
    const j = await r.json();
    if (!(j && j.success && j.file && j.file.url)) { alert(j && j.error ? j.error : '업로드 실패'); throw new Error('upload-failed'); }
    return { media_type:'video', image_url:null, video_url:j.file.url };
  } else { // youtube
    const url = document.getElementById('miYoutubeUrl').value.trim();
    if (!url) { alert('유튜브 URL을 입력하세요.'); throw new Error('no-url'); }
    return { media_type:'video', image_url:null, video_url:url };
  }
}

document.getElementById('miSave').addEventListener('click', async function(){
  try {
    // Collect basics
    const pos = document.querySelector('input[name="mi_pos"]:checked').value;
    const menu_code = (pos==='sub') ? (document.getElementById('miMenu').value||'') : '';
    if (pos==='sub' && menu_code==='') { alert('최상위 메뉴를 선택하세요.'); return; }
    const title = document.getElementById('miTitle').value.trim();
    const main_title = document.getElementById('miMainTitle').value.trim() || null;
    const sub_title = document.getElementById('miSubTitle').value.trim() || null;
    const sort_order = parseInt(document.getElementById('miSort').value||'0',10);
    const is_active = parseInt(document.getElementById('miActive').value||'1',10);
    const link_url = document.getElementById('miLink').value.trim()||null;

    const mediaPayload = await getMediaPayload();

    const payload = {
      title,
      media_type: mediaPayload.media_type,
      image_url: mediaPayload.image_url,
      video_url: mediaPayload.video_url,
      link_url,
      main_title,
      sub_title,
      position: pos,
      sub_code: (pos==='sub') ? (parseInt(menu_code,10)||null) : null,
      is_active,
      sort_order
    };

    const r = await fetch('/admin/api/main-image', { method:'POST', headers: Object.assign({'Content-Type':'application/json'}, buildAuthHeaders()), body: JSON.stringify(payload) });
    const j = await r.json();
    if (j && j.success) { alert('등록되었습니다.'); modal.close(); loadItems(); }
    else { alert((j&&j.message)||'등록 실패'); }
  } catch (e) {
    if (e && e.message==='no-file') return; // already alerted
  }
});
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
