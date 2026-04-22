<?php
/**
 * Event Management - List
 */

$pageTitle = '이벤트 관리';
$pageSubtitle = '이벤트 목록';

include __DIR__ . '/../../includes/header.php';
?>

<div class="bg-white shadow rounded-lg p-6">
  <div class="flex justify-between items-center mb-6">
    <h2 class="text-xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
    <a href="?page=event/create" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700">
      <i class="fas fa-plus mr-2"></i> 새 이벤트 추가
    </a>
  </div>

  <div class="mb-6">
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
      <div class="col-span-2">
        <div class="relative rounded-md shadow-sm">
          <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <i class="fas fa-search text-gray-400"></i>
          </div>
          <input type="text" id="searchInput" class="focus:ring-indigo-500 focus:border-indigo-500 block w-full pl-10 pr-12 sm:text-sm border-gray-300 rounded-md h-10" placeholder="검색어를 입력하세요">
        </div>
      </div>
      <div>
        <input type="date" id="fromDate" class="block w-full h-10 rounded-md border-gray-300 focus:ring-indigo-500 focus:border-indigo-500" />
      </div>
      <div>
        <input type="date" id="toDate" class="block w-full h-10 rounded-md border-gray-300 focus:ring-indigo-500 focus:border-indigo-500" />
      </div>
    </div>
  </div>

  <div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200">
      <thead class="bg-gray-50">
        <tr>
          <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
          <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">제목</th>
          <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">기간</th>
          <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">상태</th>
          <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">관리</th>
        </tr>
      </thead>
      <tbody id="eventList" class="bg-white divide-y divide-gray-200">
        <tr>
          <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">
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
  loadItems();
  $('#searchInput, #fromDate, #toDate').on('keyup change', loadItems);
  $(document).on('click', '.delete-event', function(e){
    e.preventDefault();
    if (!confirm('정말로 삭제하시겠습니까?')) return;
    const id = $(this).data('id');
    if (!id) { alert('잘못된 요청입니다. (id 누락)'); return; }
    $.ajax({
      url: '/admin/api/events/' + id,
      type: 'DELETE',
      headers: buildAuthHeaders(),
      xhrFields: { withCredentials: true },
      success: function(res){ if (res.success) { alert('삭제되었습니다.'); loadItems(); } else { alert(res.message||'삭제 중 오류'); } },
      error: function(){ alert('서버 오류'); }
    });
  });
});

function buildAuthHeaders(){
  const headers = {};
  // currentUser 우선, 없으면 auth->user(), 마지막으로 세션의 api_key 사용
  const apiKey = '<?php 
    $__api = '';
    if (isset($currentUser) && !empty($currentUser->api_key)) { $__api = $currentUser->api_key; }
    elseif (isset($auth) && method_exists($auth, 'user')) { $u = $auth->user(); if (is_array($u)) { $u = (object)$u; } if (!empty($u->api_key)) { $__api = $u->api_key; } }
    if (empty($__api) && isset($_SESSION['api_key'])) { $__api = $_SESSION['api_key']; }
    echo htmlspecialchars($__api ?? '', ENT_QUOTES);
  ?>';
  if (apiKey) { headers['X-API-KEY'] = apiKey; }
  return headers;
}

function loadItems(page=1){
  const q = $('#searchInput').val();
  const from = $('#fromDate').val();
  const to = $('#toDate').val();
  $.ajax({
    url: '/admin/api/events',
    type: 'GET',
    data: { page, per_page: 10, q, from, to },
    headers: buildAuthHeaders(),
    xhrFields: { withCredentials: true },
    success: function(res){
      if (!res.success) { $('#eventList').html('<tr><td colspan="5" class="px-6 py-4 text-center text-sm text-red-500">'+(res.message||'오류')+'</td></tr>'); return; }
      const payload = res.data || res;
      renderList(payload.data || payload);
      renderPagination(payload.pagination);
    },
    error: function(){ $('#eventList').html('<tr><td colspan="5" class="px-6 py-4 text-center text-sm text-red-500">서버 오류</td></tr>'); }
  });
}

function renderList(items){
  if (!items || items.length === 0) { $('#eventList').html('<tr><td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">등록된 이벤트가 없습니다.</td></tr>'); return; }
  let html='';
  items.forEach(function(e){
    const period = (e.start_date||'-') + ' ~ ' + (e.end_date||'-');
    html += `
      <tr class="hover:bg-gray-50">
        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${e.id}</td>
        <td class="px-6 py-4 text-sm text-gray-900">${escapeHtml(e.title||'')}</td>
        <td class="px-6 py-4 text-sm text-gray-500">${period}</td>
        <td class="px-6 py-4">
          <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full ${e.is_active == 1 ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'}">${e.is_active == 1 ? '활성' : '비활성'}</span>
        </td>
        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
          <a href="?page=event/edit&id=${e.id}" class="text-indigo-600 hover:text-indigo-900 mr-4">수정</a>
          <a href="#" class="text-red-600 hover:text-red-900 delete-event" data-id="${e.id}">삭제</a>
        </td>
      </tr>`;
  });
  $('#eventList').html(html);
}

function renderPagination(p){
  if (!p || p.total <= p.per_page) { $('#pagination').html(''); return; }
  const last = Math.ceil(p.total / p.per_page);
  const curr = p.current_page;
  let html = `
    <div class="flex-1 flex items-center justify-between">
      <div><p class="text-sm text-gray-700">총 <span class="font-medium">${p.total}</span>개</p></div>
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

<?php include __DIR__ . '/../../includes/footer.php'; ?>
