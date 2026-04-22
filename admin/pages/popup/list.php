<?php
$pageTitle = '팝업 관리';
$pageSubtitle = '팝업 목록';

include __DIR__ . '/../../includes/header.php';
?>

<div class="bg-white shadow rounded-lg p-6">
  <div class="flex justify-between items-center mb-6">
    <div>
      <h2 class="text-xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
      <p class="text-sm text-gray-500 mt-1">팝업 현황을 조회하고 빠르게 관리할 수 있습니다.</p>
    </div>
    <a href="?page=popup/create" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700">
      <i class="fas fa-plus mr-2"></i> 새 팝업 추가
    </a>
  </div>

  <div class="mb-6">
    <div class="flex flex-col sm:flex-row gap-4">
      <div class="flex-1">
        <div class="relative rounded-md shadow-sm">
          <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <i class="fas fa-search text-gray-400"></i>
          </div>
          <input type="text" id="searchInput" class="focus:ring-indigo-500 focus:border-indigo-500 block w-full pl-10 pr-12 sm:text-sm border-gray-300 rounded-md h-10" placeholder="제목, 링크 등으로 검색">
        </div>
      </div>
      <div class="w-full sm:w-48">
        <select id="activeFilter" class="block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md h-10">
          <option value="">전체 상태</option>
          <option value="1">활성</option>
          <option value="0">비활성</option>
        </select>
      </div>
    </div>
  </div>

  <div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200">
      <thead class="bg-gray-50">
        <tr>
          <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
          <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">제목</th>
          <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">이미지</th>
          <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">링크</th>
          <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">노출기간</th>
          <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">정렬</th>
          <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">상태</th>
          <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">관리</th>
        </tr>
      </thead>
      <tbody id="popupList" class="bg-white divide-y divide-gray-200">
        <tr>
          <td colspan="8" class="px-6 py-4 text-center text-sm text-gray-500">
            <div class="animate-pulse py-8"><div class="h-4 bg-gray-200 rounded w-1/4 mx-auto"></div></div>
          </td>
        </tr>
      </tbody>
    </table>
  </div>

  <div class="mt-4 flex items-center justify-between" id="pagination"></div>
</div>

<script>
$(function(){
  loadPopups();
  $('#searchInput, #activeFilter').on('keyup change', function(){ loadPopups(1); });
  $(document).on('click', '.delete-popup', function(e){
    e.preventDefault();
    const id = $(this).data('id');
    if (!confirm('정말로 삭제하시겠습니까?')) return;
    $.ajax({
      url: '/admin/api/popups/' + id,
      type: 'DELETE',
      headers: buildAuthHeaders(),
      success: function(res){
        if (res.success) {
          alert('삭제되었습니다.');
          loadPopups();
        } else {
          alert(res.message || '삭제 중 오류');
        }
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

function loadPopups(page=1){
  const q = $('#searchInput').val();
  const is_active = $('#activeFilter').val();
  $.ajax({
    url: '/admin/api/popups',
    type: 'GET',
    data: { page: page, per_page: 10, q: q, is_active: is_active },
    headers: buildAuthHeaders(),
    success: function(res){
      if (!res.success) {
        $('#popupList').html('<tr><td colspan="8" class="px-6 py-4 text-center text-sm text-red-500">'+(res.message||'목록을 불러오지 못했습니다.')+'</td></tr>');
        return;
      }
      const payload = res.data || res;
      const items = payload.data || payload;
      renderList(items);
      renderPagination(payload.pagination);
    },
    error: function(){
      $('#popupList').html('<tr><td colspan="8" class="px-6 py-4 text-center text-sm text-red-500">서버 오류</td></tr>');
    }
  });
}

function renderList(items){
  if (!items || items.length === 0) {
    $('#popupList').html('<tr><td colspan="8" class="px-6 py-4 text-center text-sm text-gray-500">등록된 팝업이 없습니다.</td></tr>');
    return;
  }
  let html = '';
  items.forEach(function(p){
    const period = (p.start_date || '-') + ' ~ ' + (p.end_date || '-');
    html += `
      <tr class="hover:bg-gray-50">
        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${p.id}</td>
        <td class="px-6 py-4 text-sm text-gray-900">${escapeHtml(p.title||'')}</td>
        <td class="px-6 py-4 text-sm text-gray-500">${p.image_url ? `<img src="${p.image_url}" class="h-10 rounded"/>` : '-'}</td>
        <td class="px-6 py-4 text-sm text-blue-600">${p.link_url ? `<a href="${p.link_url}" target="_blank">${p.link_url}</a>` : '-'}</td>
        <td class="px-6 py-4 text-sm text-gray-500">${period}</td>
        <td class="px-6 py-4 text-sm text-gray-500">${p.sort_order ?? '-'}</td>
        <td class="px-6 py-4">
          <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${p.is_active == 1 ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'}">${p.is_active == 1 ? '활성' : '비활성'}</span>
        </td>
        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
          <a href="?page=popup/edit&id=${p.id}" class="text-indigo-600 hover:text-indigo-900 mr-4">수정</a>
          <a href="#" class="text-red-600 hover:text-red-900 delete-popup" data-id="${p.id}">삭제</a>
        </td>
      </tr>`;
  });
  $('#popupList').html(html);
}

function renderPagination(p){
  if (!p || p.total <= p.per_page) { $('#pagination').html(''); return; }
  const last = Math.ceil(p.total / p.per_page);
  const curr = p.current_page;
  let html = `
    <div class="flex-1 flex items-center justify-between">
      <div><p class="text-sm text-gray-700">총 <span class="font-medium">${p.total}</span>개</p></div>
      <div class="flex items-center space-x-2">
        <button onclick="loadPopups(${curr-1})" ${curr<=1?'disabled':''} class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md ${curr<=1?'bg-gray-100 text-gray-400 cursor-not-allowed':'bg-white text-gray-700 hover:bg-gray-50'}">이전</button>
        <div class="flex space-x-1">`;
  for (let i = 1; i <= last; i++) {
    html += `<button onclick="loadPopups(${i})" class="relative inline-flex items-center px-4 py-2 border ${curr===i?'bg-indigo-50 border-indigo-500 text-indigo-600':'bg-white border-gray-300 text-gray-700 hover:bg-gray-50'} text-sm font-medium">${i}</button>`;
  }
  html += `</div>
        <button onclick="loadPopups(${curr+1})" ${curr>=last?'disabled':''} class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md ${curr>=last?'bg-gray-100 text-gray-400 cursor-not-allowed':'bg-white text-gray-700 hover:bg-gray-50'}">다음</button>
      </div>
    </div>`;
  $('#pagination').html(html);
}

function escapeHtml(str){
  if (str == null) return '';
  return String(str).replace(/[&<>"']+/g, function(s){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;'}[s]});
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
