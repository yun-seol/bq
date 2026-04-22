<?php
/**
 * Banner Management - Create
 */

$pageTitle = '배너 관리';
$pageSubtitle = '배너 등록';

include __DIR__ . '/../../includes/header.php';
?>

<div class="bg-white shadow rounded-lg p-6 max-w-4xl">
  <div class="flex justify-between items-center mb-6">
    <h2 class="text-xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
    <a href="?page=banner/list" class="text-sm text-gray-600 hover:text-gray-900"><i class="fas fa-list mr-1"></i>목록</a>
  </div>

  <form id="bannerForm" class="space-y-6">
    <div>
      <label class="block text-sm font-medium text-gray-700">제목<span class="text-red-500">*</span></label>
      <input type="text" name="title" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" required>
    </div>

    <div>
      <label class="block text-sm font-medium text-gray-700">설명</label>
      <textarea name="description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500"></textarea>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <div>
        <label class="block text-sm font-medium text-gray-700">이미지 파일</label>
        <div class="mt-1 flex items-center gap-2">
          <input type="file" id="fileImage" accept="image/*" class="hidden">
          <button type="button" id="btnPickImage" class="px-3 py-2 border rounded">파일 선택</button>
          <span id="fileName" class="text-sm text-gray-500"></span>
        </div>
        <input type="hidden" name="image_url" id="image_url">
        <div id="preview" class="mt-2"></div>
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">클릭시 이동 링크</label>
        <input type="text" name="link_url" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" placeholder="https:// 또는 내부 경로">
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <div>
        <label class="block text-sm font-medium text-gray-700">타겟</label>
        <select name="target" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
          <option value="_self">현재창</option>
          <option value="_blank">새창</option>
        </select>
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">시작일시</label>
        <input type="datetime-local" name="start_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">종료일시</label>
        <input type="datetime-local" name="end_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <div>
        <label class="block text-sm font-medium text-gray-700">페이지 선택</label>
        <select name="menu_path" id="menu_path" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
          <option value="">메인 (전체)</option>
        </select>
        <p class="text-xs text-gray-500 mt-1">최상위 메뉴(코드 3자리)를 선택합니다. 미선택 시 메인에 노출됩니다.</p>
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">위치 선택</label>
        <select name="position" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
          <option value="top">탑</option>
          <option value="upper_a">상단 A</option>
          <option value="upper_b">상단 B</option>
        </select>
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">작성일 (선택)</label>
        <input type="datetime-local" name="created_at" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
      </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <div>
        <label class="block text-sm font-medium text-gray-700">정렬</label>
        <input type="number" name="sort_order" value="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
      </div>
      <div class="flex items-center">
        <input id="is_active" name="is_active" type="checkbox" class="h-4 w-4 text-indigo-600 border-gray-300 rounded" checked>
        <label for="is_active" class="ml-2 block text-sm text-gray-700">활성</label>
      </div>
    </div>

    <div class="pt-5">
      <div class="flex justify-end">
        <a href="?page=banner/list" class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50">취소</a>
        <button type="submit" class="ml-3 inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none">
          저장
        </button>
      </div>
    </div>
  </form>
</div>

<script>
$(function(){
  $('#bannerForm').on('submit', function(e){
    e.preventDefault();
    const form = $(this);
    const data = form.serializeArray().reduce((acc, cur)=>{acc[cur.name]=cur.value;return acc;}, {});
    data.is_active = $('#is_active').is(':checked') ? 1 : 0;

    $.ajax({
      url: '/admin/api/banners',
      type: 'POST',
      contentType: 'application/json',
      data: JSON.stringify(data),
      headers: buildAuthHeaders(),
      success: function(res){
        if (res.success) {
          alert('저장되었습니다.');
          location.href='?page=banner/list';
        } else {
          alert(res.message || '저장 중 오류');
        }
      },
      error: function(xhr){
        alert('서버 오류: ' + (xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : ''));
      }
    });
  });

  // 파일 업로드 처리
  $('#btnPickImage').on('click', function(){ $('#fileImage').click(); });
  $('#fileImage').on('change', function(e){
    const f = e.target.files && e.target.files[0];
    if (!f) return;
    $('#fileName').text(f.name);
    const fd = new FormData(); fd.append('file', f);
    $.ajax({
      url: '/admin/api/board/upload.php', type: 'POST', data: fd,
      processData: false, contentType: false,
      success: function(res){
        if (res && res.success && res.file && res.file.url) {
          $('#image_url').val(res.file.url);
          $('#preview').html('<img src="'+res.file.url+'" class="h-32 rounded object-cover">');
        } else { alert(res && res.error ? res.error : '업로드 실패'); }
      },
      error: function(){ alert('업로드 중 서버 오류'); }
    });
  });

  // 최상위 메뉴 로드
  fetch('/admin/api/menu/top_levels.php')
    .then(r=>r.json()).then(j=>{
      if (j && j.success && Array.isArray(j.items)) {
        const sel = document.getElementById('menu_path');
        j.items.forEach(it=>{
          const opt = document.createElement('option');
          opt.value = it.mn_code; opt.textContent = `${it.mn_name} (${it.mn_code})`;
          sel.appendChild(opt);
        });
      }
    }).catch(()=>{});
});

function buildAuthHeaders(){
  const headers = {};
  // headers['X-API-KEY'] = 'YOUR_API_KEY_IF_NEEDED';
  return headers;
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
