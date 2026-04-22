<?php
$pageTitle = '방송 관리';
$pageSubtitle = '방송 목록';
include __DIR__ . '/../../includes/header.php';
?>

<div class="bg-white shadow rounded-lg p-6">
  <div class="flex justify-between items-center mb-6">
    <div>
      <h2 class="text-xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
      <p class="text-sm text-gray-500 mt-1">등록된 안내 방송을 관리합니다.</p>
    </div>
    <?php if (isset($auth) && in_array($auth->user()->role ?? '', ['super', 'admin'])): ?>
    <a href="?page=message/create" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700">
      <i class="fas fa-plus mr-2"></i> 새 방송 등록
    </a>
    <?php endif; ?>
  </div>

  <div class="mb-6">
    <div class="flex flex-col sm:flex-row gap-4">
      <div class="flex-1">
        <div class="relative rounded-md shadow-sm">
          <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <i class="fas fa-search text-gray-400"></i>
          </div>
          <input type="text" id="searchInput" class="focus:ring-indigo-500 focus:border-indigo-500 block w-full pl-10 pr-12 sm:text-sm border-gray-300 rounded-md h-10" placeholder="제목 또는 내용 검색">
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
          <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">예약</th>
          <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">반복</th>
          <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">상세 일정</th>
          <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">미리듣기</th>
          <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">상태</th>
          <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">관리</th>
        </tr>
      </thead>
      <tbody id="listBody" class="bg-white divide-y divide-gray-200">
        <tr><td colspan="8" class="px-6 py-4 text-center"><div class="animate-pulse">로딩 중...</div></td></tr>
      </tbody>
    </table>
  </div>
  <div id="pagination" class="mt-4 flex items-center justify-between"></div>
</div>

<script>
$(function(){
  loadItems();
  $('#searchInput, #activeFilter').on('keyup change', function(){ loadItems(1); });

  $(document).on('click', '.delete-btn', function(e){
    e.preventDefault();
    if(!confirm('정말 삭제하시겠습니까?')) return;
    const id = $(this).data('id');
    $.ajax({
      url: '/admin/api/?resource=messages&id=' + id,
      type: 'DELETE',
      headers: buildAuthHeaders(),
      success: function(res){
        if(res.success) { alert('삭제되었습니다.'); loadItems(); }
        else { alert('오류: ' + res.message); }
      }
    });
  });
});

function loadItems(page=1){
  const q = $('#searchInput').val();
  const is_active = $('#activeFilter').val();
  $.ajax({
    url: '/admin/api/index.php?resource=messages',
    data: { page: page, per_page: 10, q: q, is_active: is_active },
    headers: buildAuthHeaders(),
    success: function(res){
      if(!res.success) {
        $('#listBody').html('<tr><td colspan="8" class="text-center py-4 text-red-500">불러오기 실패</td></tr>');
        return;
      }
      renderList(res.data.data);
      renderPagination(res.data.pagination);
    },
    error: function() {
        $('#listBody').html('<tr><td colspan="8" class="text-center py-4 text-red-500">서버 오류</td></tr>');
    }
  });
}

function renderList(items){
  if(!items || items.length === 0){
    $('#listBody').html('<tr><td colspan="8" class="text-center py-4 text-gray-500">데이터가 없습니다.</td></tr>');
    return;
  }
  let html = '';
  items.forEach(item => {
    let detail = [];
    
    // Reservation Detail
    if(item.is_reserved == 1) {
        detail.push(`<div class="text-xs text-blue-600 mb-1"><i class="far fa-calendar-check mr-1"></i>예약: ${item.play_datetime ? item.play_datetime.substring(0,16) : '-'}</div>`);
    }
    
    // Repeat Detail
    if(item.is_repeat == 1) {
         const days = item.days_of_week ? item.days_of_week.split(',').map(d => getDayName(d)).join(',') : '매일';
         const time = item.play_time ? item.play_time.substring(0,5) : '';
         
         let seasonText = '전체';
         if(item.season === 'winter') seasonText = '동절기';
         else if(item.season === 'summer') seasonText = '하절기'; else if(item.season === 'spring') seasonText = '봄'; else if(item.season === 'fall') seasonText = '가을';
         
         const holiday = item.exclude_holiday == 1 ? '<span class="text-red-500 text-xs ml-1">(휴일X)</span>' : '';
         detail.push(`<div class="text-xs text-green-600"><i class="fas fa-sync-alt mr-1"></i>반복: [${seasonText}] ${days} ${time} ${holiday}</div>`);
    }
    
    if(detail.length === 0) detail.push('<span class="text-gray-400 text-xs">일정 없음</span>');

    html += `
      <tr class="hover:bg-gray-50">
        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${item.id}</td>
        <td class="px-6 py-4 text-sm font-medium text-gray-900">
            <a href="?page=message/view&id=${item.id}" class="hover:text-indigo-600 hover:underline">${escapeHtml(item.title)}</a>
        </td>
        <td class="px-6 py-4 text-center">
            ${item.is_reserved==1 ? '<span class="text-blue-600 font-bold">Y</span>' : '<span class="text-gray-300">N</span>'}
        </td>
        <td class="px-6 py-4 text-center">
            ${item.is_repeat==1 ? '<span class="text-green-600 font-bold">Y</span>' : '<span class="text-gray-300">N</span>'}
        </td>
        <td class="px-6 py-4 text-sm text-gray-500">${detail.join('')}</td>
        <td class="px-6 py-4 text-sm text-gray-500">
          ${item.audio_path ? `<audio controls src="${item.audio_path}" class="h-8 w-32"></audio>` : '<span class="text-xs text-gray-400">파일 없음</span>'}
        </td>
        <td class="px-6 py-4 text-center text-sm">
           ${item.is_active == 1 ? '<span class="px-2 py-1 bg-green-100 text-green-800 rounded-full text-xs font-semibold">활성</span>' : '<span class="px-2 py-1 bg-gray-100 text-gray-800 rounded-full text-xs">비활성</span>'}
        </td>
        <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
          ${isAdmin ? `<a href="?page=message/edit&id=${item.id}" class="text-indigo-600 hover:text-indigo-900 mr-3">수정</a>
          <button class="text-red-600 hover:text-red-900 delete-btn" data-id="${item.id}">삭제</button>` : ''}
        </td>
      </tr>
    `;
  });
  $('#listBody').html(html);
}

function renderPagination(p){
   if (!p || p.total <= p.per_page) { $('#pagination').html(''); return; }
  const last = Math.ceil(p.total / p.per_page);
  const curr = p.current_page;
  
  let html = `
    <div class="flex-1 flex items-center justify-between">
      <div><p class="text-sm text-gray-700">총 <span class="font-medium">${p.total}</span>개</p></div>
      <div class="flex items-center space-x-2">
        <button onclick="loadItems(${curr-1})" ${curr<=1?'disabled':''} class="px-3 py-1 border rounded ${curr<=1?'bg-gray-100 text-gray-400':'bg-white hover:bg-gray-50'}">이전</button>
        <button onclick="loadItems(${curr+1})" ${curr>=last?'disabled':''} class="px-3 py-1 border rounded ${curr>=last?'bg-gray-100 text-gray-400':'bg-white hover:bg-gray-50'}">다음</button>
      </div>
    </div>`;
  $('#pagination').html(html);
}

const isAdmin = <?php echo (isset($auth) && in_array($auth->user()->role ?? '', ['super', 'admin'])) ? 'true' : 'false'; ?>;

function getDayName(d) {
  const map = { '0':'일', '1':'월', '2':'화', '3':'수', '4':'목', '5':'금', '6':'토' };
  return map[d] || d;
}

function escapeHtml(str){
  if (!str) return '';
  return String(str).replace(/[&<>"']/g, function(s){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;'}[s]});
}
function buildAuthHeaders(){
  const headers = {};
  headers['X-API-KEY'] = '<?php echo (isset($currentUser) && is_object($currentUser) && isset($currentUser->api_key)) ? $currentUser->api_key : (defined("API_KEY") ? API_KEY : ""); ?>';
  return headers;
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
