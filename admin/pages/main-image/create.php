<?php
/**
 * Main Image Management - Create
 */

$pageTitle = '메인이미지 관리';
$pageSubtitle = '메인이미지 등록';

include __DIR__ . '/../../includes/header.php';
?>

<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/lang/summernote-ko-KR.min.js"></script>

<div class="bg-white shadow rounded-lg p-6 max-w-4xl">
  <div class="flex justify-between items-center mb-6">
    <h2 class="text-xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
    <a href="?page=main-image/list" class="text-sm text-gray-600 hover:text-gray-900"><i class="fas fa-list mr-1"></i>목록</a>
  </div>

  <form id="miForm" class="space-y-8">
    <section class="space-y-4">
      <h3 class="text-lg font-semibold text-gray-900">기본 정보</h3>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
          <span class="block text-sm font-medium text-gray-700">노출 위치</span>
          <div class="mt-2 flex flex-wrap gap-4 text-sm text-gray-700">
            <label class="inline-flex items-center gap-2">
              <input type="radio" name="position" value="main" class="accent-indigo-600" checked>
              <span>main (공통)</span>
            </label>
            <label class="inline-flex items-center gap-2">
              <input type="radio" name="position" value="sub" class="accent-indigo-600">
              <span>sub (최상위 메뉴)</span>
            </label>
          </div>
        </div>
        <div id="subMenuWrap" class="hidden">
          <label class="block text-sm font-medium text-gray-700">최상위 메뉴</label>
          <select id="menuSelect" class="mt-2 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"></select>
          <p class="mt-1 text-xs text-gray-500">sub 선택 시 연결할 최상위 메뉴를 지정하세요.</p>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="md:col-span-1">
          <label class="block text-sm font-medium text-gray-700">내부 제목<span class="text-red-500">*</span></label>
          <input type="text" id="title" name="title" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" required>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">메인 타이틀</label>
          <input type="text" id="main_title" name="main_title" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" placeholder="히어로 영역 메인 문구">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">서브 타이틀</label>
          <input type="text" id="sub_title" name="sub_title" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" placeholder="보조 설명 문구">
        </div>
      </div>

      <div>
        <label class="block text-sm font-medium text-gray-700">설명</label>
        <textarea name="description" id="description" class="mt-2"></textarea>
        <p class="mt-1 text-xs text-gray-500">히어로 영역에 보여줄 상세 설명을 입력하세요.</p>
      </div>
    </section>

    <section class="space-y-4">
      <h3 class="text-lg font-semibold text-gray-900">미디어 설정</h3>
      <div class="flex flex-wrap gap-4 text-sm text-gray-700">
        <label class="inline-flex items-center gap-3 rounded-lg border border-gray-200 px-4 py-3 hover:border-indigo-300">
          <input type="radio" name="media_type" value="image" class="accent-indigo-600" checked>
          <span>이미지</span>
        </label>
        <label class="inline-flex items-center gap-3 rounded-lg border border-gray-200 px-4 py-3 hover:border-indigo-300">
          <input type="radio" name="media_type" value="video" class="accent-indigo-600">
          <span>영상 파일</span>
        </label>
        <label class="inline-flex items-center gap-3 rounded-lg border border-gray-200 px-4 py-3 hover:border-indigo-300">
          <input type="radio" name="media_type" value="youtube" class="accent-indigo-600">
          <span>유튜브 URL</span>
        </label>
      </div>

      <div id="imageBox" class="space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center gap-3">
          <input type="file" id="imageFile" accept="image/*" class="hidden">
          <button id="btnPickImage" class="inline-flex items-center gap-2 px-4 py-2 border border-gray-200 rounded-lg text-sm text-gray-700 hover:bg-gray-50">
            <i class="far fa-image"></i>
            이미지 선택
          </button>
          <span id="imageFileName" class="text-sm text-gray-500"></span>
        </div>
      </div>

      <div id="videoBox" class="hidden space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center gap-3">
          <input type="file" id="videoFile" accept="video/*" class="hidden">
          <button id="btnPickVideo" class="inline-flex items-center gap-2 px-4 py-2 border border-gray-200 rounded-lg text-sm text-gray-700 hover:bg-gray-50">
            <i class="fas fa-file-video"></i>
            영상 파일 선택
          </button>
          <span id="videoFileName" class="text-sm text-gray-500"></span>
        </div>
      </div>

      <div id="youtubeBox" class="hidden">
        <label class="text-sm font-medium text-gray-700">유튜브 URL</label>
        <input type="text" id="youtubeUrl" class="mt-2 block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="https://www.youtube.com/watch?v=...">
      </div>

      <div class="border rounded-lg bg-gray-50 p-4 text-sm text-gray-500" id="mediaPreview">등록할 이미지 또는 영상이 여기에 표시됩니다.</div>
    </section>

    <section class="space-y-4">
      <h3 class="text-lg font-semibold text-gray-900">링크 및 노출 설정</h3>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
          <label class="block text-sm font-medium text-gray-700">링크 URL</label>
          <input type="text" id="link_url" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" placeholder="https:// 또는 내부 경로">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">타겟</label>
          <select id="target" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
            <option value="_self">현재창</option>
            <option value="_blank">새창</option>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
          <label class="block text-sm font-medium text-gray-700">시작일시</label>
          <input type="datetime-local" id="start_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">종료일시</label>
          <input type="datetime-local" id="end_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div>
          <label class="block text-sm font-medium text-gray-700">정렬</label>
          <input type="number" id="sort_order" value="0" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
        </div>
        <div class="flex items-center">
          <input id="is_active" type="checkbox" class="h-4 w-4 text-indigo-600 border-gray-300 rounded" checked>
          <label for="is_active" class="ml-2 block text-sm text-gray-700">활성</label>
        </div>
      </div>
    </section>

    <div class="flex justify-end gap-3 pt-4">
      <a href="?page=main-image/list" class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50">취소</a>
      <button type="submit" class="inline-flex items-center justify-center gap-2 py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none">
        <i class="fas fa-save"></i>
        등록하기
      </button>
    </div>
  </form>
</div>

<script>
let currentSubCode = '';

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

$(function(){
  $('#description').summernote({
    height: 260,
    lang: 'ko-KR',
    toolbar: [
      ['style', ['style']],
      ['font', ['bold', 'underline', 'clear']],
      ['color', ['color']],
      ['para', ['ul', 'ol', 'paragraph']],
      ['insert', ['link', 'picture', 'video']],
      ['view', ['fullscreen', 'codeview']]
    ]
  });

  $('input[name="position"]').on('change', toggleSubMenu);
  toggleSubMenu();

  $('#menuSelect').on('change', function(){
    const v = $(this).val();
    currentSubCode = (v === undefined || v === null) ? '' : String(v).padStart(3, '0');
  });

  $('input[name="media_type"]').on('change', function(){
    updateMediaSections();
    renderMediaPreview();
  });
  updateMediaSections();

  $('#btnPickImage').on('click', function(e){ e.preventDefault(); $('#imageFile').trigger('click'); });
  $('#imageFile').on('change', function(e){
    const file = e.target.files && e.target.files[0];
    $('#imageFileName').text(file ? file.name : '');
    renderMediaPreview();
  });

  $('#btnPickVideo').on('click', function(e){ e.preventDefault(); $('#videoFile').trigger('click'); });
  $('#videoFile').on('change', function(e){
    const file = e.target.files && e.target.files[0];
    $('#videoFileName').text(file ? file.name : '');
    renderMediaPreview();
  });

  $('#youtubeUrl').on('input', renderMediaPreview);

  $('#miForm').on('submit', async function(e){
    e.preventDefault();
    $('#description').val($('#description').summernote('code'));

    const position = $('input[name="position"]:checked').val();
    if (position === 'sub' && !$('#menuSelect').val()) {
      alert('최상위 메뉴를 선택하세요.');
      return;
    }

    try {
      const mediaPayload = await getMediaPayload();
      const selectedValue = $('#menuSelect').val();
      const stringSubCode = (selectedValue !== undefined && selectedValue !== null && selectedValue !== '')
        ? String(selectedValue).padStart(3, '0') : null;

      const payload = {
        position,
        sub_code: position === 'sub' ? stringSubCode : null,
        title: $('#title').val().trim(),
        main_title: $('#main_title').val().trim() || null,
        sub_title: $('#sub_title').val().trim() || null,
        description: $('#description').val(),
        media_type: mediaPayload.media_type,
        image_url: mediaPayload.image_url,
        video_url: mediaPayload.video_url,
        link_url: $('#link_url').val().trim() || null,
        target: $('#target').val(),
        start_date: $('#start_date').val() || null,
        end_date: $('#end_date').val() || null,
        sort_order: parseInt($('#sort_order').val() || '0', 10),
        is_active: $('#is_active').is(':checked') ? 1 : 0
      };

      const response = await fetch(mainImageApiUrl(), {
        method: 'POST',
        headers: Object.assign({'Content-Type':'application/json'}, buildAuthHeaders()),
        body: JSON.stringify(payload)
      });
      const result = await response.json();
      if (result && result.success) {
        alert('등록되었습니다.');
        window.location.href='?page=main-image/list';
      } else {
        alert((result && result.message) || '등록 중 오류');
      }
    } catch (err) {
      if (err && ['no-file','upload-failed','no-url'].includes(err.message)) {
        return;
      }
      alert('등록 중 오류가 발생했습니다.');
    }
  });
});

function toggleSubMenu(){
  const isSub = $('input[name="position"]:checked').val() === 'sub';
  $('#subMenuWrap').toggleClass('hidden', !isSub);
  if (!isSub) {
    currentSubCode = '';
    $('#menuSelect').val('');
  }
  if (isSub && $('#menuSelect').children().length === 0) {
    loadTopMenus();
  } else if (isSub) {
    if (currentSubCode) {
      $('#menuSelect').val(currentSubCode);
    }
  }
}

function updateMediaSections(){
  const type = $('input[name="media_type"]:checked').val();
  $('#imageBox').toggleClass('hidden', type !== 'image');
  $('#videoBox').toggleClass('hidden', type !== 'video');
  $('#youtubeBox').toggleClass('hidden', type !== 'youtube');
}

let previewUrl = null;
function renderMediaPreview(){
  const type = $('input[name="media_type"]:checked').val();
  const box = $('#mediaPreview');
  box.empty();

  if (previewUrl) {
    URL.revokeObjectURL(previewUrl);
    previewUrl = null;
  }

  if (type === 'image') {
    const file = $('#imageFile')[0].files[0];
    if (file) {
      previewUrl = URL.createObjectURL(file);
      box.html(`<img src="${previewUrl}" alt="미리보기" class="max-h-72 rounded">`);
    } else {
      box.text('등록할 이미지 또는 영상이 여기에 표시됩니다.');
    }
  } else if (type === 'video') {
    const file = $('#videoFile')[0].files[0];
    if (file) {
      previewUrl = URL.createObjectURL(file);
      box.html(`<video src="${previewUrl}" controls class="rounded" style="width:400px; max-width:100%;"></video>`);
    } else {
      box.text('등록할 이미지 또는 영상이 여기에 표시됩니다.');
    }
  } else {
    const url = $('#youtubeUrl').val().trim();
    if (url) {
      const embedUrl = url.replace('watch?v=','embed/');
      box.html(`<div class="rounded overflow-hidden" style="width:400px; max-width:100%; aspect-ratio:16/9;"><iframe src="${embedUrl}" class="w-full h-full" allowfullscreen></iframe></div>`);
    } else {
      box.text('등록할 이미지 또는 영상이 여기에 표시됩니다.');
    }
  }
}

async function getMediaPayload(){
  const type = $('input[name="media_type"]:checked').val();
  if (type === 'image') {
    const file = $('#imageFile')[0].files[0];
    if (!file) { alert('이미지 파일을 선택하세요.'); throw new Error('no-file'); }
    const fd = new FormData(); fd.append('file', file);
    const r = await fetch('/admin/api/board/upload.php', { method:'POST', body: fd });
    const j = await r.json();
    if (!(j && j.success && j.file && j.file.url)) { alert(j && j.error ? j.error : '이미지 업로드 실패'); throw new Error('upload-failed'); }
    return { media_type: 'image', image_url: j.file.url, video_url: null };
  }
  if (type === 'video') {
    const file = $('#videoFile')[0].files[0];
    if (!file) { alert('영상 파일을 선택하세요.'); throw new Error('no-file'); }
    const fd = new FormData(); fd.append('file', file);
    const r = await fetch('/admin/api/board/upload.php', { method:'POST', body: fd });
    const j = await r.json();
    if (!(j && j.success && j.file && j.file.url)) { alert(j && j.error ? j.error : '영상 업로드 실패'); throw new Error('upload-failed'); }
    return { media_type: 'video', image_url: null, video_url: j.file.url };
  }
  const url = $('#youtubeUrl').val().trim();
  if (!url) { alert('유튜브 URL을 입력하세요.'); throw new Error('no-url'); }
  return { media_type: 'video', image_url: null, video_url: url };
}

function loadTopMenus(){
  const sel = $('#menuSelect');
  sel.html('<option value="">불러오는 중...</option>');
  fetch('/admin/api/menu/top_levels.php')
    .then(r=>r.json())
    .then(j=>{
      if (!(j && j.success)) { sel.html('<option value="">목록 불러오기 실패</option>'); return; }
      const options = (j.items || []).map(it=>`<option value="${it.mn_code}">${it.mn_name} (${it.mn_code})</option>`).join('');
      sel.html('<option value="">선택하세요</option>'+options);
      if (currentSubCode) {
        sel.val(currentSubCode);
        // keep selected code
      }
    })
    .catch(()=>{
      sel.html('<option value="">서버 오류</option>');
    });
}

function buildAuthHeaders(){
  const headers = {};
  headers['X-API-KEY'] = '<?php echo isset($currentUser) && !empty($currentUser->api_key) ? htmlspecialchars($currentUser->api_key, ENT_QUOTES) : '';?>';
  return headers;
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
