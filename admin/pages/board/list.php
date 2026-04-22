<?php
/**
 * Board Management - List
 */

$pageTitle = '게시판 관리';
$pageSubtitle = '게시판 목록';

include __DIR__ . '/../../includes/header.php';
?>

<div class="bg-white shadow rounded-lg p-6">
  <div class="flex justify-between items-center mb-6">
    <h2 class="text-xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
    <a href="?page=board/create" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700">
      <i class="fas fa-plus mr-2"></i> 새 게시판 추가
    </a>
  </div>

  <div class="mb-6 space-y-6">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center">
      <div class="flex-1">
        <label for="searchInput" class="sr-only">게시판 검색</label>
        <div class="relative rounded-md shadow-sm">
          <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <i class="fas fa-search text-gray-400"></i>
          </div>
          <input type="text" id="searchInput" class="focus:ring-indigo-500 focus:border-indigo-500 block w-full pl-10 pr-12 sm:text-sm border-gray-300 rounded-md h-11" placeholder="게시판명, 테이블명, 설명 등으로 검색">
          <button type="button" id="resetSearch" class="absolute inset-y-0 right-0 px-3 text-sm text-gray-400 hover:text-gray-600 hidden" aria-label="검색 초기화">
            <i class="fas fa-times-circle"></i>
          </button>
        </div>
      </div>
      <div class="w-full lg:w-auto flex gap-2 justify-end">
        <select id="activeFilter" class="block w-full lg:w-44 pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md h-11">
          <option value="">전체 상태</option>
          <option value="1">활성</option>
          <option value="0">비활성</option>
        </select>
        <button type="button" id="refreshBoards" class="inline-flex items-center justify-center px-3 lg:px-4 py-2 lg:py-0 border border-gray-200 rounded-md text-sm text-gray-600 hover:bg-gray-50 h-11">
          <i class="fas fa-rotate-right mr-2"></i>새로고침
        </button>
      </div>
    </div>

    <div class="flex flex-wrap gap-2" id="quickFilterChips">
      <button type="button" class="chip-filter px-3 py-1.5 rounded-full text-sm border border-gray-200 bg-gray-100 text-gray-700" data-value="">전체</button>
      <button type="button" class="chip-filter px-3 py-1.5 rounded-full text-sm border border-gray-200 bg-white text-gray-600 hover:bg-gray-50" data-value="1">활성</button>
      <button type="button" class="chip-filter px-3 py-1.5 rounded-full text-sm border border-gray-200 bg-white text-gray-600 hover:bg-gray-50" data-value="0">비활성</button>
    </div>

    <div id="boardStats" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <div class="stat-card rounded-xl border border-gray-100 bg-gray-50/60 p-4 flex items-start gap-3" data-stat="total">
        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-indigo-100 text-indigo-600"><i class="fas fa-layer-group"></i></div>
        <div>
          <p class="text-xs text-gray-500 uppercase tracking-wide">총 게시판</p>
          <p class="text-2xl font-semibold text-gray-900 stat-value">0</p>
          <p class="text-xs text-gray-400 mt-1">전체 등록 수 기준</p>
        </div>
      </div>
      <div class="stat-card rounded-xl border border-gray-100 bg-gray-50/60 p-4 flex items-start gap-3" data-stat="active">
        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-green-100 text-green-600"><i class="fas fa-toggle-on"></i></div>
        <div>
          <p class="text-xs text-gray-500 uppercase tracking-wide">활성 게시판</p>
          <p class="text-2xl font-semibold text-gray-900 stat-value">0</p>
          <p class="text-xs text-gray-400 mt-1">현재 페이지 집계</p>
        </div>
      </div>
      <div class="stat-card rounded-xl border border-gray-100 bg-gray-50/60 p-4 flex items-start gap-3" data-stat="inactive">
        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-100 text-amber-600"><i class="fas fa-power-off"></i></div>
        <div>
          <p class="text-xs text-gray-500 uppercase tracking-wide">비활성 게시판</p>
          <p class="text-2xl font-semibold text-gray-900 stat-value">0</p>
          <p class="text-xs text-gray-400 mt-1">현재 페이지 집계</p>
        </div>
      </div>
      <div class="stat-card rounded-xl border border-gray-100 bg-gray-50/60 p-4 flex items-start gap-3" data-stat="updated">
        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-blue-100 text-blue-600"><i class="fas fa-clock"></i></div>
        <div>
          <p class="text-xs text-gray-500 uppercase tracking-wide">최근 업데이트</p>
          <p class="text-base font-semibold text-gray-900 stat-value">-</p>
          <p class="text-xs text-gray-400 mt-1">가장 최근 수정 시각</p>
        </div>
      </div>
    </div>
  </div>

  <div class="md:hidden" id="boardCardGrid" aria-live="polite"></div>

  <div class="hidden md:block">
    <div class="overflow-x-auto border border-gray-100 rounded-lg">
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">게시판명</th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">테이블명</th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">설명</th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">옵션</th>
            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">상태</th>
            <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">관리</th>
          </tr>
        </thead>
        <tbody id="boardList" class="bg-white divide-y divide-gray-200">
          <tr>
            <td colspan="7" class="px-6 py-8 text-center text-sm text-gray-500">
              <div class="animate-pulse space-y-3">
                <div class="h-4 bg-gray-200 rounded w-3/4 mx-auto"></div>
                <div class="h-4 bg-gray-200 rounded w-1/2 mx-auto"></div>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <div class="mt-6" id="pagination"></div>
</div>

<script>
let currentPage = 1;
let searchDebounce = null;

$(function(){
  loadItems();

  $('#searchInput').on('input', function(){
    const val = $(this).val();
    toggleResetButton(val);
    if (searchDebounce) clearTimeout(searchDebounce);
    searchDebounce = setTimeout(()=> loadItems(1), 250);
  });

  $('#resetSearch').on('click', function(){
    $('#searchInput').val('');
    toggleResetButton('');
    loadItems(1);
    $('#searchInput').focus();
  });

  $('#activeFilter').on('change', function(){
    setActiveChip($(this).val());
    loadItems(1);
  });

  $('#quickFilterChips').on('click', '.chip-filter', function(){
    const val = $(this).data('value');
    $('#activeFilter').val(val);
    setActiveChip(val);
    loadItems(1);
  });

  $('#refreshBoards').on('click', function(){
    loadItems(currentPage);
  });

  $(document).on('click', '.delete-board', function(e){
    e.preventDefault();
    const id = $(this).data('id');
    if (!confirm('정말로 삭제하시겠습니까?')) return;
    $.ajax({
      url: '/admin/api/boards/index.php?id=' + encodeURIComponent(id),
      type: 'DELETE',
      headers: buildAuthHeaders(),
      success: function(res){
        if (res.success) { alert('삭제되었습니다.'); loadItems(currentPage); }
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

function toggleResetButton(value){
  if (value && value.length > 0) {
    $('#resetSearch').removeClass('hidden');
  } else {
    $('#resetSearch').addClass('hidden');
  }
}

function setActiveChip(value){
  $('#quickFilterChips .chip-filter').each(function(){
    const isActive = String($(this).data('value')) === String(value || '');
    $(this).toggleClass('bg-gray-100 text-gray-700', isActive);
    $(this).toggleClass('bg-white text-gray-600', !isActive);
  });
}

function showLoadingState(){
  $('#boardList').html(`
    <tr>
      <td colspan="7" class="px-6 py-8 text-center text-sm text-gray-500">
        <div class="animate-pulse space-y-3">
          <div class="h-4 bg-gray-200 rounded w-3/4 mx-auto"></div>
          <div class="h-4 bg-gray-200 rounded w-1/2 mx-auto"></div>
        </div>
      </td>
    </tr>`);

  $('#boardCardGrid').html(`
    <div class="border border-gray-100 rounded-xl p-6 bg-gray-50/60 text-center text-sm text-gray-500">
      <div class="animate-pulse space-y-3">
        <div class="h-4 bg-gray-200 rounded w-1/2 mx-auto"></div>
        <div class="h-4 bg-gray-200 rounded w-1/3 mx-auto"></div>
      </div>
    </div>`);
}

function loadItems(page=1){
  currentPage = page;
  const q = $('#searchInput').val();
  const is_active = $('#activeFilter').val();
  showLoadingState();

  $.ajax({
    url: '/admin/api/boards/index.php',
    type: 'GET',
    data: { page: page, per_page: 10, q: q, is_active: is_active },
    headers: buildAuthHeaders(),
    success: function(res){
      if (!res || !res.success) {
        const msg = res && res.message ? res.message : '목록을 불러오지 못했습니다.';
        renderError(msg);
        return;
      }
      const payload = res.data || res;
      const items = payload.data || payload;
      renderList(items);
      renderCards(items);
      renderPagination(payload.pagination);
      updateStats(items, payload.pagination);
    },
    error: function(){
      renderError('서버 오류가 발생했습니다.');
    }
  });
}

function renderError(message){
  $('#boardList').html(`<tr><td colspan="7" class="px-6 py-6 text-center text-sm text-red-500">${escapeHtml(message)}</td></tr>`);
  $('#boardCardGrid').html(`<div class="border border-red-200 bg-red-50 text-red-600 rounded-xl p-6 text-sm text-center">${escapeHtml(message)}</div>`);
  updateStats([], null);
  $('#pagination').html('');
}

function renderList(items){
  if (!Array.isArray(items) || items.length === 0) {
    $('#boardList').html('<tr><td colspan="7" class="px-6 py-6 text-center text-sm text-gray-500">등록된 게시판이 없습니다.</td></tr>');
    return;
  }

  let html='';
  items.forEach(function(b){
    const opts = [b.use_category==1?'분류':'', b.use_comment==1?'댓글':'', b.use_attachment==1?'첨부':''].filter(Boolean).join(', ');
    const latest = formatDate(b.updated_at || b.created_at);
    html += `
      <tr class="hover:bg-indigo-50/30 transition">
        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${b.id}</td>
        <td class="px-6 py-4 text-sm font-semibold text-gray-900">${escapeHtml(b.name||'')}</td>
        <td class="px-6 py-4 text-sm text-gray-500">${escapeHtml(b.table_name||'')}</td>
        <td class="px-6 py-4 text-sm text-gray-600">${escapeHtml(b.description||'')}</td>
        <td class="px-6 py-4 text-sm text-gray-500">${opts || '-'}</td>
        <td class="px-6 py-4">
          <span class="px-2.5 py-1 inline-flex text-xs font-semibold rounded-full ${b.is_active == 1 ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700'}">${b.is_active == 1 ? '활성' : '비활성'}</span>
        </td>
        <td class="px-6 py-4 whitespace-nowrap text-right text-sm">
          <div class="inline-flex items-center gap-2">
            <a href="?page=board/manage&table=${encodeURIComponent(b.short_code || b.table_name || '')}" class="inline-flex items-center px-3 py-1.5 border border-gray-200 rounded-md text-xs font-medium text-gray-600 hover:bg-gray-50">게시글</a>
            <a href="?page=board/edit&id=${b.id}" class="inline-flex items-center px-3 py-1.5 border border-indigo-200 bg-indigo-50 text-xs font-medium text-indigo-600 rounded-md hover:bg-indigo-100">설정</a>
            <button type="button" class="inline-flex items-center px-3 py-1.5 border border-red-200 bg-red-50 text-xs font-medium text-red-600 rounded-md hover:bg-red-100 delete-board" data-id="${b.id}">삭제</button>
          </div>
          <div class="text-xs text-gray-400 mt-1">최근 수정: ${latest}</div>
        </td>
      </tr>`;
  });
  $('#boardList').html(html);
}

function renderCards(items){
  if (!Array.isArray(items) || items.length === 0) {
    $('#boardCardGrid').html('<div class="border border-dashed border-gray-200 rounded-xl p-6 text-center text-sm text-gray-500">등록된 게시판이 없습니다.</div>');
    return;
  }

  const html = items.map(function(b){
    const opts = [b.use_category==1?'분류':'', b.use_comment==1?'댓글':'', b.use_attachment==1?'첨부':''].filter(Boolean).join(', ');
    const latest = formatDate(b.updated_at || b.created_at);
    return `
      <article class="border border-gray-100 rounded-xl shadow-sm bg-white p-4 space-y-3">
        <div class="flex items-start justify-between gap-2">
          <div>
            <h3 class="text-base font-semibold text-gray-900">${escapeHtml(b.name||'')}</h3>
            <p class="text-xs text-gray-400 mt-0.5">${escapeHtml(b.table_name||'')}</p>
          </div>
          <span class="px-2.5 py-1 inline-flex text-xs font-semibold rounded-full ${b.is_active == 1 ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700'}">${b.is_active == 1 ? '활성' : '비활성'}</span>
        </div>
        <p class="text-sm text-gray-600 leading-relaxed">${escapeHtml(b.description||'')}</p>
        <div class="grid grid-cols-2 gap-3 text-xs text-gray-500">
          <div class="space-y-1">
            <p class="font-medium text-gray-700">옵션</p>
            <p>${opts || '-'}</p>
          </div>
          <div class="space-y-1 text-right">
            <p class="font-medium text-gray-700">최근 수정</p>
            <p>${latest}</p>
          </div>
        </div>
        <div class="flex flex-wrap gap-2 pt-2 border-t border-dashed">
          <a href="?page=board/manage&table=${encodeURIComponent(b.short_code || b.table_name || '')}" class="flex-1 inline-flex justify-center items-center px-3 py-2 text-xs font-medium rounded-md border border-gray-200 text-gray-600 hover:bg-gray-50">게시글</a>
          <a href="?page=board/edit&id=${b.id}" class="flex-1 inline-flex justify-center items-center px-3 py-2 text-xs font-medium rounded-md border border-indigo-200 bg-indigo-50 text-indigo-600 hover:bg-indigo-100">설정</a>
          <button type="button" class="flex-1 inline-flex justify-center items-center px-3 py-2 text-xs font-medium rounded-md border border-red-200 bg-red-50 text-red-600 hover:bg-red-100 delete-board" data-id="${b.id}">삭제</button>
        </div>
      </article>`;
  }).join('');

  $('#boardCardGrid').html(`<div class="space-y-4">${html}</div>`);
}

function renderPagination(p){
  if (!p || !p.total || p.total <= p.per_page) {
    $('#pagination').html('');
    return;
  }

  const last = Math.max(1, Math.ceil(p.total / p.per_page));
  const curr = Math.min(Math.max(1, p.current_page || 1), last);
  const maxButtons = 5;
  let start = Math.max(1, curr - Math.floor(maxButtons / 2));
  let end = Math.min(last, start + maxButtons - 1);
  if (end - start < maxButtons - 1) {
    start = Math.max(1, end - maxButtons + 1);
  }

  let pagesHtml = '';
  for (let i = start; i <= end; i++) {
    pagesHtml += `<button type="button" onclick="loadItems(${i})" class="inline-flex items-center justify-center px-3 py-2 text-sm font-medium rounded-md border ${curr === i ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm' : 'bg-white text-gray-600 border-gray-200 hover:bg-gray-50'}">${i}</button>`;
  }

  const summary = `총 <span class="font-semibold text-gray-900">${p.total}</span>개 · ${curr}/${last} 페이지`;

  const html = `
    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between p-4 border border-gray-100 rounded-lg bg-gray-50/60">
      <div class="text-sm text-gray-600">${summary}</div>
      <div class="flex items-center gap-2">
        <button type="button" onclick="loadItems(${curr-1})" ${curr<=1?'disabled':''} class="inline-flex items-center px-3 py-2 rounded-md border text-sm font-medium ${curr<=1?'bg-gray-100 text-gray-400 border-gray-200 cursor-not-allowed':'bg-white text-gray-600 border-gray-200 hover:bg-gray-50'}">
          <i class="fas fa-angle-left mr-1"></i> 이전
        </button>
        <div class="flex items-center gap-1">${pagesHtml}</div>
        <button type="button" onclick="loadItems(${curr+1})" ${curr>=last?'disabled':''} class="inline-flex items-center px-3 py-2 rounded-md border text-sm font-medium ${curr>=last?'bg-gray-100 text-gray-400 border-gray-200 cursor-not-allowed':'bg-white text-gray-600 border-gray-200 hover:bg-gray-50'}">
          다음 <i class="fas fa-angle-right ml-1"></i>
        </button>
      </div>
    </div>`;

  $('#pagination').html(html);
}

function updateStats(items, pagination){
  const total = pagination && pagination.total ? pagination.total : (items ? items.length : 0);
  const activeCount = Array.isArray(items) ? items.filter(b => Number(b.is_active) === 1).length : 0;
  const inactiveCount = Array.isArray(items) ? items.filter(b => Number(b.is_active) !== 1).length : 0;
  const latest = Array.isArray(items) && items.length > 0
    ? items.reduce((acc, cur)=>{
        const dt = cur.updated_at || cur.created_at || '';
        if (!dt) return acc;
        return !acc || dt > acc ? dt : acc;
      }, '')
    : '';

  updateStatValue('total', total);
  updateStatValue('active', activeCount);
  updateStatValue('inactive', inactiveCount);
  updateStatValue('updated', latest ? formatDateTime(latest) : '-');
}

function updateStatValue(key, value){
  const target = $(`#boardStats [data-stat="${key}"] .stat-value`);
  if (target.length) {
    target.text(value);
  }
}

function formatDate(dt){
  if (!dt) return '-';
  return String(dt).replace('T', ' ').slice(0, 16);
}

function formatDateTime(dt){
  if (!dt) return '-';
  const trimmed = String(dt).replace('T', ' ').slice(0, 19);
  return trimmed;
}

function escapeHtml(str){
  if (str == null) return '';
  return String(str).replace(/[&<>"']+/g, function(s){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;'}[s]});
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
