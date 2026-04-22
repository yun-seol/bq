<?php
/**
 * Popup Management - Create
 */

$pageTitle = '팝업 관리';
$pageSubtitle = '팝업 등록';

include __DIR__ . '/../../includes/header.php';
?>

<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css" rel="stylesheet">

<div class="bg-white shadow rounded-lg p-6 max-w-4xl">
  <div class="flex justify-between items-start mb-6">
    <div>
      <h2 class="text-xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
      <p class="text-sm text-gray-500 mt-1">이미지, 링크, 노출기간 등을 설정해 새로운 팝업을 등록합니다.</p>
    </div>
    <a href="?page=popup/list" class="text-sm text-gray-600 hover:text-gray-900"><i class="fas fa-list mr-1"></i>목록</a>
  </div>

  <form id="popupForm" class="space-y-8 divide-y divide-gray-100">
    <section class="space-y-4">
      <div class="flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900">기본 정보</h3>
        <span class="text-xs text-gray-400">필수 항목을 확인하세요</span>
      </div>
      <div class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700">제목<span class="text-red-500">*</span></label>
          <input type="text" name="title" id="title" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" required>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">내용</label>
          <textarea name="content" id="content" rows="5" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500"></textarea>
        </div>
      </div>
    </section>

    <section class="space-y-4 pt-6">
      <div class="flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900">이미지 · 링크</h3>
        <span class="text-xs text-gray-400">팝업 클릭 시 이동할 링크와 이미지를 설정합니다</span>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="md:col-span-2 space-y-3">
          <div>
            <label class="block text-sm font-medium text-gray-700">이미지 파일</label>
            <div class="mt-2 flex items-center gap-2">
              <input type="file" id="fileImage" accept="image/*" class="hidden">
              <button type="button" id="btnPickImage" class="px-3 py-2 border border-gray-300 rounded-md text-sm text-gray-700 bg-gray-50 hover:bg-gray-100">파일 선택</button>
              <span id="fileName" class="text-sm text-gray-500"></span>
            </div>
            <input type="hidden" name="image_url" id="image_url">
          </div>
          <div id="preview" class="rounded-lg border border-dashed border-gray-300 bg-gray-50/80 min-h-[120px] flex items-center justify-center text-sm text-gray-400"></div>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">클릭시 링크</label>
          <input type="text" name="link_url" id="link_url" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" placeholder="https:// 또는 내부 경로">
          <p class="text-xs text-gray-400 mt-1">외부 링크는 `https://` 를 포함해주세요.</p>
        </div>
      </div>
    </section>

    <section class="space-y-4 pt-6">
      <div class="flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900">디자인 · 위치</h3>
        <span class="text-xs text-gray-400">팝업 창 크기와 좌표를 지정합니다</span>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div>
          <label class="block text-sm font-medium text-gray-700">가로(px)</label>
          <input type="number" name="width" id="width" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" min="0">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">세로(px)</label>
          <input type="number" name="height" id="height" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" min="0">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">정렬</label>
          <input type="number" name="sort_order" id="sort_order" value="0" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
          <p id="sortHint" class="mt-1 text-xs text-gray-500"></p>
        </div>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div>
          <label class="block text-sm font-medium text-gray-700">X 위치</label>
          <input type="number" name="position_x" id="position_x" value="0" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Y 위치</label>
          <input type="number" name="position_y" id="position_y" value="0" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
        </div>
        <div class="flex items-center gap-2 border border-gray-200 rounded-lg px-3 py-2 bg-gray-50">
          <input id="is_active" name="is_active" type="checkbox" class="h-4 w-4 text-indigo-600 border-gray-300 rounded" checked>
          <label for="is_active" class="text-sm text-gray-700">등록 후 즉시 노출</label>
        </div>
      </div>
    </section>

    <section class="space-y-4 pt-6">
      <div class="flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900">노출 기간 · 옵션</h3>
        <span class="text-xs text-gray-400">기간이 없으면 상시 노출됩니다</span>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div>
          <label class="block text-sm font-medium text-gray-700">시작일시</label>
          <input type="datetime-local" name="start_date" id="start_date" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">종료일시</label>
          <input type="datetime-local" name="end_date" id="end_date" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
        </div>
        <div class="flex items-center gap-2 border border-gray-200 rounded-lg px-3 py-2 bg-gray-50">
          <input id="is_show_close_button" name="is_show_close_button" type="checkbox" class="h-4 w-4 text-indigo-600 border-gray-300 rounded" checked>
          <label for="is_show_close_button" class="text-sm text-gray-700">닫기 버튼 표시</label>
        </div>
      </div>
      <div class="flex items-center gap-2 border border-gray-200 rounded-lg px-3 py-2 bg-gray-50">
        <input id="is_show_today" name="is_show_today" type="checkbox" class="h-4 w-4 text-indigo-600 border-gray-300 rounded" checked>
        <label for="is_show_today" class="text-sm text-gray-700">"오늘 하루 보지 않기" 버튼 표시</label>
      </div>
    </section>

    <div class="pt-6 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
      <p class="text-xs text-gray-400">저장 시 팝업 목록에서 즉시 확인할 수 있습니다.</p>
      <div class="flex gap-2 md:justify-end">
        <a href="?page=popup/list" class="inline-flex items-center justify-center px-4 py-2 rounded-md border border-gray-300 bg-white text-sm font-medium text-gray-700 hover:bg-gray-50">취소</a>
        <button type="submit" class="inline-flex items-center justify-center px-4 py-2 rounded-md border border-transparent text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700">저장</button>
      </div>
    </div>
  </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/lang/summernote-ko-KR.min.js"></script>
<script>
$(function(){
  $('#content').summernote({
    height: 280,
    lang: 'ko-KR',
    toolbar: [
      ['style', ['style']],
      ['font', ['bold', 'underline', 'clear']],
      ['color', ['color']],
      ['para', ['ul', 'ol', 'paragraph']],
      ['insert', ['link', 'picture', 'video']],
      ['view', ['fullscreen', 'codeview']]
    ],
    callbacks: {
      onImageUpload: function(files){
        for(let i=0;i<files.length;i++) uploadEditorImage(files[i]);
      }
    }
  });

  $('#popupForm').on('submit', function(e){
    e.preventDefault();
    const form = $(this);
    const data = form.serializeArray().reduce((acc, cur)=>{acc[cur.name]=cur.value;return acc;}, {});
    data.is_active = $('#is_active').is(':checked') ? 1 : 0;
    data.is_show_close_button = $('#is_show_close_button').is(':checked') ? 1 : 0;
    data.is_show_today = $('#is_show_today').is(':checked') ? 1 : 0;
    data.content = $('#content').summernote('code');

    $.ajax({
      url: '/admin/api/popups',
      type: 'POST',
      contentType: 'application/json',
      data: JSON.stringify(data),
      headers: buildAuthHeaders(),
      success: function(res){
        if (res.success) { alert('저장되었습니다.'); location.href='?page=popup/list'; }
        else { alert(res.message || '저장 중 오류'); }
      },
      error: function(xhr){ alert('서버 오류: ' + (xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : '')); }
    });
  });

  $('#btnPickImage').on('click', function(){ $('#fileImage').click(); });
  $('#fileImage').on('change', function(e){
    const f = e.target.files && e.target.files[0];
    if (!f) return;
    $('#fileName').text(f.name);
    const fd = new FormData(); fd.append('file', f);
    $.ajax({
      url: '/admin/api/board/upload.php',
      type: 'POST', data: fd, processData: false, contentType: false,
      success: function(res){
        if (res && res.success && res.file && res.file.url) {
          $('#image_url').val(res.file.url);
          $('#preview').html('<img src="'+res.file.url+'" class="h-32 rounded object-cover">');
        } else { alert(res && res.error ? res.error : '업로드 실패'); }
      },
      error: function(){ alert('업로드 중 서버 오류'); }
    });
  });

  prefillDefaults();
});

function uploadEditorImage(file){
  const fd = new FormData();
  fd.append('file', file);
  fetch('/admin/api/board/upload.php', { method:'POST', body: fd })
    .then(r=>r.json())
    .then(res=>{
      if(res && res.success && res.file && res.file.url){
        $('#content').summernote('insertImage', res.file.url);
      } else {
        alert(res && res.error ? res.error : '이미지 업로드 실패');
      }
    })
    .catch(()=>alert('이미지 업로드 중 오류가 발생했습니다.'));
}

function prefillDefaults(){
  const now = new Date();
  setIfEmpty($('#start_date'), formatDateForInput(now));
  setIfEmpty($('#end_date'), formatDateForInput(addDays(now, 7)));

  $.ajax({
    url: '/admin/api/popups?page=1&per_page=1',
    type: 'GET',
    headers: buildAuthHeaders(),
    success: function(res){
      let items = [];
      if (res && res.data && res.data.data) { items = res.data.data; }
      else if (res && res.data) { items = res.data; }
      const latest = Array.isArray(items) && items.length > 0 ? items[0] : null;
      if (!latest) {
        $('#sortHint').text('등록된 팝업이 없어 기본값(0)으로 설정되었습니다.');
        return;
      }

      if (!$('#width').val() && latest.width) $('#width').val(latest.width);
      if (!$('#height').val() && latest.height) $('#height').val(latest.height);
      if (!$('#position_x').val() && latest.position_x !== null) $('#position_x').val(latest.position_x);
      if (!$('#position_y').val() && latest.position_y !== null) $('#position_y').val(latest.position_y);
      if (!$('#link_url').val() && latest.link_url) $('#link_url').val(latest.link_url);

      if (latest.start_date) setIfEmpty($('#start_date'), normalizeDateString(latest.start_date));
      if (latest.end_date) setIfEmpty($('#end_date'), normalizeDateString(latest.end_date));

      $('#is_active').prop('checked', latest.is_active == 1);
      $('#is_show_close_button').prop('checked', latest.is_show_close_button == 1);
      $('#is_show_today').prop('checked', latest.is_show_today == 1);

      const nextSort = (parseInt(latest.sort_order, 10) || 0) + 1;
      $('#sort_order').val(nextSort);
      $('#sortHint').text('최근 등록된 팝업(sort_order: '+ (latest.sort_order ?? 0) +')을 기준으로 다음 값('+ nextSort +')이 설정되었습니다.');

      if (!$('#title').val()) {
        const latestId = parseInt(latest.id, 10) || 0;
        $('#title').val('새 팝업 ' + (latestId + 1));
      }

      if (!hasSummernoteContent()) {
        $('#content').summernote('code', latest.content || '');
      }
    },
    error: function(){
      $('#sortHint').text('기본값 조회 중 오류가 발생하여 직접 입력이 필요합니다.');
    }
  });
}

function setIfEmpty($el, value){ if (!$el.val()) { $el.val(value); } }

function addDays(date, days){ const d = new Date(date.getTime()); d.setDate(d.getDate() + days); return d; }

function formatDateForInput(date){
  const tzOffset = date.getTimezoneOffset() * 60000;
  return new Date(date.getTime() - tzOffset).toISOString().slice(0,16);
}

function normalizeDateString(str){
  if (!str) return '';
  const normalized = str.replace(' ', 'T');
  if (normalized.length >= 16) return normalized.slice(0,16);
  return normalized;
}

function buildAuthHeaders(){
  const headers = {};
  headers['X-API-KEY'] = '<?php echo isset($currentUser) && !empty($currentUser->api_key) ? htmlspecialchars($currentUser->api_key, ENT_QUOTES) : '';?>';
  return headers;
}

function hasSummernoteContent(){
  const code = $('#content').summernote('code');
  return code && code.trim() !== '' && code !== '<p><br></p>';
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
