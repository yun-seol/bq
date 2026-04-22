<?php
/**
 * Board Management - Create
 */

$pageTitle = '게시판 관리';
$pageSubtitle = '게시판 등록';

include __DIR__ . '/../../includes/header.php';
?>

<div class="bg-white shadow rounded-lg p-6 max-w-4xl">
  <div class="flex justify-between items-center mb-6">
    <h2 class="text-xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
    <a href="?page=board/list" class="text-sm text-gray-600 hover:text-gray-900"><i class="fas fa-list mr-1"></i>목록</a>
  </div>

  <form id="boardForm" class="space-y-6">
    <div>
      <label class="block text-sm font-medium text-gray-700">게시판명<span class="text-red-500">*</span></label>
      <input type="text" name="name" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" required>
    </div>
    <div>
      <label class="block text-sm font-medium text-gray-700">테이블명<span class="text-red-500">*</span></label>
      <input type="text" name="table_name" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" placeholder="영문/숫자/언더스코어" required>
    </div>
    <div>
      <label class="block text-sm font-medium text-gray-700">설명</label>
      <textarea name="description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500"></textarea>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
      <label class="inline-flex items-center"><input type="checkbox" name="use_category" class="h-4 w-4 text-indigo-600 border-gray-300 rounded"><span class="ml-2 text-sm">분류 사용</span></label>
      <label class="inline-flex items-center"><input type="checkbox" name="use_comment" class="h-4 w-4 text-indigo-600 border-gray-300 rounded"><span class="ml-2 text-sm">댓글 사용</span></label>
      <label class="inline-flex items-center"><input type="checkbox" name="use_attachment" class="h-4 w-4 text-indigo-600 border-gray-300 rounded"><span class="ml-2 text-sm">첨부 사용</span></label>
      <label class="inline-flex items-center"><input type="checkbox" name="is_active" checked class="h-4 w-4 text-indigo-600 border-gray-300 rounded"><span class="ml-2 text-sm">활성</span></label>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <div>
        <label class="block text-sm font-medium text-gray-700">카테고리 개수</label>
        <input type="number" name="category_count" min="0" value="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
      </div>
      <div class="md:col-span-2">
        <label class="block text-sm font-medium text-gray-700">카테고리 종류(콤마 구분)</label>
        <input type="text" name="category_types" placeholder="공지, 자유, 질문" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <div>
        <label class="block text-sm font-medium text-gray-700">첨부파일 개수 제한</label>
        <input type="number" name="attachment_limit" min="0" value="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
      </div>
      <div class="flex items-end">
        <label class="inline-flex items-center"><input type="checkbox" name="use_rss" class="h-4 w-4 text-indigo-600 border-gray-300 rounded"><span class="ml-2 text-sm">RSS 자동 생성</span></label>
      </div>
    </div>

    <div class="border-t pt-4 mt-4">
      <h3 class="text-sm font-semibold text-gray-800 mb-3">여분 필드(옵션) 10개</h3>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div><label class="block text-xs text-gray-600">extra1</label><input type="text" name="extra1" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></div>
        <div><label class="block text-xs text-gray-600">extra2</label><input type="text" name="extra2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></div>
        <div><label class="block text-xs text-gray-600">extra3</label><input type="text" name="extra3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></div>
        <div><label class="block text-xs text-gray-600">extra4</label><input type="text" name="extra4" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></div>
        <div><label class="block text-xs text-gray-600">extra5</label><input type="text" name="extra5" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></div>
        <div><label class="block text-xs text-gray-600">extra6</label><input type="text" name="extra6" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></div>
        <div><label class="block text-xs text-gray-600">extra7</label><input type="text" name="extra7" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></div>
        <div><label class="block text-xs text-gray-600">extra8</label><input type="text" name="extra8" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></div>
        <div><label class="block text-xs text-gray-600">extra9</label><input type="text" name="extra9" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></div>
        <div><label class="block text-xs text-gray-600">extra10</label><input type="text" name="extra10" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></div>
      </div>
      <p class="mt-2 text-xs text-gray-500">여분 필드는 게시판별 옵션(예: 목록 타입, 표시 컬럼, 추가 정책 등)을 저장하는 용도로 사용할 수 있습니다.</p>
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
$(function(){
  $('#boardForm').on('submit', function(e){
    e.preventDefault();
    const data = formToJson($(this));
    data.use_category = !!data.use_category ? 1 : 0;
    data.use_comment = !!data.use_comment ? 1 : 0;
    data.use_attachment = !!data.use_attachment ? 1 : 0;
    data.is_active = !!data.is_active ? 1 : 0;
    data.category_count = parseInt(data.category_count||'0',10)||0;
    data.attachment_limit = parseInt(data.attachment_limit||'0',10)||0;
    data.use_rss = !!data.use_rss ? 1 : 0;

    $.ajax({
      url: '/admin/api/boards/index.php',
      type: 'POST',
      contentType: 'application/json',
      data: JSON.stringify(data),
      headers: buildAuthHeaders(),
      success: function(res){ if (res.success) { alert('저장되었습니다.'); location.href='?page=board/list'; } else { alert(res.message||'저장 중 오류'); } },
      error: function(xhr){ alert('서버 오류: ' + (xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : '')); }
    });
  });
});

function formToJson($f){ const d={}; $f.serializeArray().forEach(i=>d[i.name]=i.value); return d; }
function buildAuthHeaders(){ const h={}; h['X-API-KEY'] = '<?php echo isset($currentUser) && !empty($currentUser->api_key) ? htmlspecialchars($currentUser->api_key, ENT_QUOTES) : '';?>'; return h; }
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
