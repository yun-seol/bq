<?php
/**
 * Board Management - Edit
 */

$pageTitle = '게시판 관리';
$pageSubtitle = '게시판 수정';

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
      <a href="?page=board/list" class="text-sm text-gray-600 hover:text-gray-900 mr-4"><i class="fas fa-list mr-1"></i>목록</a>
      <a href="#" id="deleteBtn" class="text-sm text-red-600 hover:text-red-800"><i class="fas fa-trash mr-1"></i>삭제</a>
    </div>
  </div>

  <form id="boardForm" class="space-y-6">
    <input type="hidden" name="id" value="<?php echo $id; ?>">

    <div>
      <label class="block text-sm font-medium text-gray-700">게시판명<span class="text-red-500">*</span></label>
      <input type="text" name="name" id="name" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" required>
    </div>
    <div>
      <label class="block text-sm font-medium text-gray-700">테이블명<span class="text-red-500">*</span></label>
      <input type="text" name="table_name" id="table_name" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" required>
    </div>
    <div>
      <label class="block text-sm font-medium text-gray-700">설명</label>
      <textarea name="description" id="description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500"></textarea>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
      <label class="inline-flex items-center"><input type="checkbox" id="use_category" name="use_category" class="h-4 w-4 text-indigo-600 border-gray-300 rounded"><span class="ml-2 text-sm">분류 사용</span></label>
      <label class="inline-flex items-center"><input type="checkbox" id="use_comment" name="use_comment" class="h-4 w-4 text-indigo-600 border-gray-300 rounded"><span class="ml-2 text-sm">댓글 사용</span></label>
      <label class="inline-flex items-center"><input type="checkbox" id="use_attachment" name="use_attachment" class="h-4 w-4 text-indigo-600 border-gray-300 rounded"><span class="ml-2 text-sm">첨부 사용</span></label>
      <label class="inline-flex items-center"><input type="checkbox" id="is_active" name="is_active" class="h-4 w-4 text-indigo-600 border-gray-300 rounded"><span class="ml-2 text-sm">활성</span></label>
    </div>

    <div class="pt-5">
      <div class="flex justify-end">
        <a href="?page=board/list" class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50">취소</a>
        <button type="submit" class="ml-3 inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700">저장</button>
      </div>
    </div>
  </form>
</div>

<script>
const id = <?php echo $id; ?>;
$(function(){
  loadItem();
  $('#boardForm').on('submit', function(e){
    e.preventDefault();
    const data = formToJson($(this));
    data.use_category = $('#use_category').is(':checked') ? 1 : 0;
    data.use_comment = $('#use_comment').is(':checked') ? 1 : 0;
    data.use_attachment = $('#use_attachment').is(':checked') ? 1 : 0;
    data.is_active = $('#is_active').is(':checked') ? 1 : 0;

    $.ajax({
      url: '/admin/api/boards/' + id,
      type: 'PUT',
      contentType: 'application/json',
      data: JSON.stringify(data),
      headers: buildAuthHeaders(),
      success: function(res){ if (res.success) { alert('수정되었습니다.'); location.href='?page=board/list'; } else { alert(res.message||'수정 중 오류'); } },
      error: function(xhr){ alert('서버 오류: ' + (xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : '')); }
    });
  });

  $('#deleteBtn').on('click', function(e){
    e.preventDefault();
    if (!confirm('정말로 삭제하시겠습니까?')) return;
    $.ajax({
      url: '/admin/api/boards/' + id,
      type: 'DELETE',
      headers: buildAuthHeaders(),
      success: function(res){ if (res.success) { alert('삭제되었습니다.'); location.href='?page=board/list'; } else { alert(res.message||'삭제 중 오류'); } },
      error: function(){ alert('서버 오류'); }
    });
  });
});

function loadItem(){
  $.ajax({
    url: '/admin/api/boards/' + id,
    type: 'GET',
    headers: buildAuthHeaders(),
    success: function(res){
      if (!res.success) { alert(res.message || '데이터를 불러오지 못했습니다.'); return; }
      const b = res.data || res;
      $('#name').val(b.name||'');
      $('#table_name').val(b.table_name||'');
      $('#description').val(b.description||'');
      $('#use_category').prop('checked', b.use_category == 1);
      $('#use_comment').prop('checked', b.use_comment == 1);
      $('#use_attachment').prop('checked', b.use_attachment == 1);
      $('#is_active').prop('checked', b.is_active == 1);
    },
    error: function(){ alert('서버 오류'); }
  });
}

function formToJson($f){ const d={}; $f.serializeArray().forEach(i=>d[i.name]=i.value); return d; }
function buildAuthHeaders(){ const h={}; h['X-API-KEY'] = '<?php echo isset($currentUser) && !empty($currentUser->api_key) ? htmlspecialchars($currentUser->api_key, ENT_QUOTES) : '';?>'; return h; }
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
