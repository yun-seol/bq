<?php
/**
 * Banner Management - Edit
 */

$pageTitle = '배너 관리';
$pageSubtitle = '배너 수정';

include __DIR__ . '/../../includes/header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
  echo '<div class="bg-white shadow rounded-lg p-6 max-w-3xl text-red-600">잘못된 접근입니다. ID가 필요합니다.</div>';
  include __DIR__ . '/../../includes/footer.php';
  exit;
}
?>

<div class="bg-white shadow rounded-lg p-6 max-w-4xl">
  <div class="flex justify-between items-center mb-6">
    <h2 class="text-xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
    <div>
      <a href="?page=banner/list" class="text-sm text-gray-600 hover:text-gray-900 mr-4"><i class="fas fa-list mr-1"></i>목록</a>
      <a href="#" id="deleteBtn" class="text-sm text-red-600 hover:text-red-800"><i class="fas fa-trash mr-1"></i>삭제</a>
    </div>
  </div>

  <form id="bannerForm" class="space-y-6">
    <input type="hidden" name="id" value="<?php echo $id; ?>">

    <div>
      <label class="block text-sm font-medium text-gray-700">제목<span class="text-red-500">*</span></label>
      <input type="text" name="title" id="title" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" required>
    </div>

    <div>
      <label class="block text-sm font-medium text-gray-700">설명</label>
      <textarea name="description" id="description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500"></textarea>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <div>
        <label class="block text-sm font-medium text-gray-700">이미지 URL</label>
        <input type="text" name="image_url" id="image_url" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">링크 URL</label>
        <input type="text" name="link_url" id="link_url" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <div>
        <label class="block text-sm font-medium text-gray-700">타겟</label>
        <select name="target" id="target" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
          <option value="_self">현재창</option>
          <option value="_blank">새창</option>
        </select>
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">시작일시</label>
        <input type="datetime-local" name="start_date" id="start_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">종료일시</label>
        <input type="datetime-local" name="end_date" id="end_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <div>
        <label class="block text-sm font-medium text-gray-700">정렬</label>
        <input type="number" name="sort_order" id="sort_order" value="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
      </div>
      <div class="flex items-center">
        <input id="is_active" name="is_active" type="checkbox" class="h-4 w-4 text-indigo-600 border-gray-300 rounded">
        <label for="is_active" class="ml-2 block text-sm text-gray-700">활성</label>
      </div>
    </div>

    <div class="pt-5">
      <div class="flex justify-end">
        <a href="?page=banner/list" class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50">취소</a>
        <button type="submit" class="ml-3 inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none">저장</button>
      </div>
    </div>
  </form>
</div>

<script>
const id = <?php echo $id; ?>;
$(function(){
  loadBanner();
  $('#bannerForm').on('submit', function(e){
    e.preventDefault();
    const data = formToJson($(this));
    data.is_active = $('#is_active').is(':checked') ? 1 : 0;
    
    // 빈 날짜 필드를 null로 변환
    if (data.start_date === '' || data.start_date === undefined) {
      data.start_date = null;
    }
    if (data.end_date === '' || data.end_date === undefined) {
      data.end_date = null;
    }
    $.ajax({
      url: '/admin/api/banners/' + id,
      type: 'PUT',
      contentType: 'application/json',
      data: JSON.stringify(data),
      headers: buildAuthHeaders(),
      success: function(res){
        if (res.success) {
          alert('수정되었습니다.');
          location.href='?page=banner/list';
        } else {
          alert(res.message || '수정 중 오류');
        }
      },
      error: function(xhr){
        alert('서버 오류: ' + (xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : ''));
      }
    });
  });

  $('#deleteBtn').on('click', function(e){
    e.preventDefault();
    if (!confirm('정말로 삭제하시겠습니까?')) return;
    $.ajax({
      url: '/admin/api/banners/' + id,
      type: 'DELETE',
      headers: buildAuthHeaders(),
      success: function(res){
        if (res.success) { alert('삭제되었습니다.'); location.href='?page=banner/list'; }
        else { alert(res.message || '삭제 중 오류'); }
      },
      error: function(){ alert('서버 오류'); }
    });
  });
});

function loadBanner(){
  $.ajax({
    url: '/admin/api/banners/' + id,
    type: 'GET',
    headers: buildAuthHeaders(),
    success: function(res){
      if (!res.success) { alert(res.message || '데이터를 불러오지 못했습니다.'); return; }
      const b = res.data || res;
      $('#title').val(b.title||'');
      $('#description').val(b.description||'');
      $('#image_url').val(b.image_url||'');
      $('#link_url').val(b.link_url||'');
      $('#target').val(b.target||'_self');
      $('#start_date').val(toLocalInputValue(b.start_date));
      $('#end_date').val(toLocalInputValue(b.end_date));
      $('#sort_order').val(b.sort_order ?? 0);
      $('#is_active').prop('checked', (b.is_active == 1));
    },
    error: function(){ alert('서버 오류'); }
  });
}

function toLocalInputValue(dt){
  if (!dt) return '';
  // Expect 'YYYY-MM-DD HH:MM:SS' -> 'YYYY-MM-DDTHH:MM'
  return dt.replace(' ', 'T').slice(0,16);
}

function formToJson($form){
  const data = {};
  $form.serializeArray().forEach(function(i){ data[i.name]=i.value; });
  return data;
}

function buildAuthHeaders(){
  const headers = {};
  // headers['X-API-KEY'] = 'YOUR_API_KEY_IF_NEEDED';
  return headers;
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
