<?php
/**
 * Main Image Management - Edit
 */

$pageTitle = '메인이미지 관리';
$pageSubtitle = '메인이미지 수정';

include __DIR__ . '/../../includes/header.php';

?>
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/lang/summernote-ko-KR.min.js"></script>
<?php

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
  echo '<div class="bg-white shadow rounded-lg p-6 max-w-3xl text-red-600">잘못된 접근입니다. ID가 필요합니다.</div>';
  include __DIR__ . '/../../includes/footer.php';
  exit;
}

if (isset($_GET['debug'])) { 
  try {
    if (class_exists('Database')) {
      $db = Database::getInstance();
      $pdo = $db->getConnection();
      $prefix = defined('DB_PREFIX') ? DB_PREFIX : 'botanical_';
      $table = $prefix . 'main_images';
      $st = $pdo->prepare("SELECT * FROM `{$table}` WHERE id = ? LIMIT 1");
      $st->execute([$id]);
      $row = $st->fetch(PDO::FETCH_ASSOC) ?: null;
      echo '<pre style="padding:12px; background:#111; color:#0f0; font-size:12px; overflow:auto;">';
      var_dump($row);
      echo '</pre>';
    } else {
      echo '<pre>Database class not found</pre>';
    }
  } catch (Throwable $__e) {
    echo '<pre>'.htmlspecialchars($__e->getMessage(), ENT_QUOTES, 'UTF-8').'</pre>';
  }
}

// Server-side defaults for initial render
$mediaType = 'image';
$imageUrl = '';
$videoUrl = '';
try {
  if (class_exists('Database')) {
    $db = Database::getInstance();
    $pdo = $db->getConnection();
    $prefix = defined('DB_PREFIX') ? DB_PREFIX : 'botanical_';
    $table = $prefix . 'main_images';
    $st = $pdo->prepare("SELECT * FROM `{$table}` WHERE id = ? LIMIT 1");
    $st->execute([$id]);
    $row = $st->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($row) {
      $videoUrl = trim((string)($row['video_url'] ?? ''));
      $imageUrl = trim((string)($row['image_url'] ?? ''));
      if ($imageUrl === '') {
        foreach (['image','file_url','url'] as $k) {
          if (!empty($row[$k])) { $imageUrl = (string)$row[$k]; break; }
        }
      }
      $mt = strtolower((string)($row['media_type'] ?? ''));
      if ($mt !== 'image' && $mt !== 'video') { $mt = ($videoUrl !== '') ? 'video' : 'image'; }
      $mediaType = $mt;
    }
  }
} catch (Throwable $__e) { /* ignore server-side prefill errors */ }
?>

<div class="bg-white shadow rounded-lg p-6 max-w-4xl">
  <div class="flex justify-between items-center mb-6">
    <h2 class="text-xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
    <div>
      <a href="?page=main-image/list" class="text-sm text-gray-600 hover:text-gray-900 mr-4"><i class="fas fa-list mr-1"></i>목록</a>
      <a href="#" id="deleteBtn" class="text-sm text-red-600 hover:text-red-800"><i class="fas fa-trash mr-1"></i>삭제</a>
    </div>
  </div>

  <form id="miForm" class="space-y-6">
    <input type="hidden" name="id" value="<?php echo $id; ?>">

    <section class="space-y-4">
      <h3 class="text-lg font-semibold text-gray-900">노출 위치</h3>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
          <span class="block text-sm font-medium text-gray-700">위치 선택</span>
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
          <p class="mt-1 text-xs text-gray-500">sub 위치 선택 시 노출할 최상위 메뉴를 지정하세요.</p>
        </div>
      </div>
    </section>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <div class="md:col-span-1">
        <label class="block text-sm font-medium text-gray-700">제목<span class="text-red-500">*</span></label>
        <input type="text" name="title" id="title" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" required>
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">메인 타이틀</label>
        <input type="text" name="main_title" id="main_title" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" placeholder="메인 영역에 표시할 제목">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">서브 타이틀</label>
        <input type="text" name="sub_title" id="sub_title" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" placeholder="보조 설명 문구">
      </div>
    </div>

    <div>
      <label class="block text-sm font-medium text-gray-700">설명</label>
      <textarea name="description" id="description" class="mt-1 block w-full"></textarea>
    </div>

    <div class="space-y-4">
      <div>
        <span class="block text-sm font-medium text-gray-700">콘텐츠 유형 <?php echo $mediaType; ?></span>
        <div class="mt-2 flex flex-wrap gap-4 text-sm">
          <label class="inline-flex items-center gap-2">
            <input type="radio" name="media_type" value="image" <?php if($mediaType == 'image') echo 'checked'; ?>>
            <span>이미지</span>
          </label>
          <label class="inline-flex items-center gap-2">
            <input type="radio" name="media_type" value="video" <?php if($mediaType == 'video') echo 'checked'; ?>>
            <span>영상</span>
          </label>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
          <label class="block text-sm font-medium text-gray-700">이미지 URL</label>
          <input type="text" name="image_url" id="image_url" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" value="<?php echo htmlspecialchars($imageUrl ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="<?php echo htmlspecialchars($imageUrl ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">영상 URL</label>
          <input type="text" name="video_url" id="video_url" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" value="<?php echo htmlspecialchars($videoUrl ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="<?php echo htmlspecialchars($videoUrl ?? '', ENT_QUOTES, 'UTF-8'); ?>">
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div id="imageUploadBox" class="flex flex-col sm:flex-row sm:items-center gap-3">
          <input type="file" id="imageFile" accept="image/*" class="hidden">
          <button id="btnPickImage" class="inline-flex items-center gap-2 px-4 py-2 border border-gray-200 rounded-lg text-sm text-gray-700 hover:bg-gray-50">
            <i class="far fa-image"></i>
            이미지 선택
          </button>
          <span id="imageFileName" class="text-sm text-gray-500"></span>
        </div>
        <div id="videoUploadBox" class="hidden flex flex-col sm:flex-row sm:items-center gap-3">
          <input type="file" id="videoFile" accept="video/*" class="hidden">
          <button id="btnPickVideo" class="inline-flex items-center gap-2 px-4 py-2 border border-gray-200 rounded-lg text-sm text-gray-700 hover:bg-gray-50">
            <i class="fas fa-file-video"></i>
            영상 파일 선택
          </button>
          <span id="videoFileName" class="text-sm text-gray-500"></span>
        </div>
      </div>

      <div class="border rounded-lg bg-gray-50 p-4" id="mediaPreview">등록된 이미지/영상이 여기에 미리보기로 표시됩니다.</div>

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
        <a href="?page=main-image/list" class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50">취소</a>
        <button type="submit" class="ml-3 inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none">수정</button>
      </div>
    </div>
  </form>
</div>

<script>
const id = <?php echo $id; ?>;
let currentMenuPath = '';
let currentSubCode = '';
let menuListLoaded = false;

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

  $('input[name="media_type"]').on('change', function(){ renderMediaPreview(); updateUploadBoxes(); });
  $('#image_url, #video_url').on('input', renderMediaPreview);
  $('input[name="position"]').on('change', handlePositionChange);
  $('#menuSelect').on('change', function(){
    currentMenuPath = $(this).find('option:selected').data('path') || $(this).val() || '';
    currentSubCode = $(this).val() || '';
  });

  $('#btnPickImage').on('click', function(e){ e.preventDefault(); $('#imageFile').trigger('click'); });
  $('#imageFile').on('change', function(e){
    const f = e.target.files && e.target.files[0];
    $('#imageFileName').text(f ? f.name : '');
    if (!f) return;
    const fd = new FormData(); fd.append('file', f);
    fetch('/admin/api/board/upload.php', { method:'POST', body: fd })
      .then(r=>r.json())
      .then(j=>{ if (j && j.success && j.file && j.file.url) { $('#image_url').val(j.file.url); renderMediaPreview(); } else { alert((j && j.error) || '업로드 실패'); } })
      .catch(function(){ alert('업로드 실패'); });
  });

  $('#btnPickVideo').on('click', function(e){ e.preventDefault(); $('#videoFile').trigger('click'); });
  $('#videoFile').on('change', function(e){
    const f = e.target.files && e.target.files[0];
    $('#videoFileName').text(f ? f.name : '');
    if (!f) return;
    const fd = new FormData(); fd.append('file', f);
    fetch('/admin/api/board/upload.php', { method:'POST', body: fd })
      .then(r=>r.json())
      .then(j=>{ if (j && j.success && j.file && j.file.url) { $('#video_url').val(j.file.url); renderMediaPreview(); } else { alert((j && j.error) || '업로드 실패'); } })
      .catch(function(){ alert('업로드 실패'); });
  });

  updateUploadBoxes();
  // Render once using server-side prefilled values before AJAX
  renderMediaPreview();
  // Then load fresh data via API and re-render
  // 주의: loadItem()이 서버 렌더 값을 덮어쓸 수 있음
  loadItem();

  $('#miForm').on('submit', function(e){
    e.preventDefault();
    $('#description').val($('#description').summernote('code'));
    const data = formToJson($(this));
    const position = $('input[name="position"]:checked').val() || 'main';
    data.position = position;
    if (position === 'sub') {
      const menuCode = $('#menuSelect').val();
      if (!menuCode) {
        alert('최상위 메뉴를 선택하세요.');
        return;
      }
      data.menu_path = currentMenuPath || menuCode;
      data.sub_code = (menuCode !== undefined && menuCode !== null && menuCode !== '')
        ? String(menuCode).padStart(3, '0')
        : null;
    } else {
      data.menu_path = null;
      data.sub_code = null;
    }
    data.is_active = $('#is_active').is(':checked') ? 1 : 0;
    
    // 빈 날짜 필드를 null로 변환
    if (data.start_date === '' || data.start_date === undefined) {
      data.start_date = null;
    }
    if (data.end_date === '' || data.end_date === undefined) {
      data.end_date = null;
    }

    $.ajax({
      url: mainImageApiUrl(id, 'PUT'),
      type: 'POST',
      contentType: 'application/json',
      data: JSON.stringify(data),
      headers: buildAuthHeaders(),
      success: function(res){
        if (res.success) {
          alert('수정되었습니다.');
          location.href='?page=main-image/list';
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
      url: mainImageApiUrl(id, 'DELETE'),
      type: 'POST',
      headers: buildAuthHeaders(),
      success: function(res){
        if (res.success) {
          alert('삭제되었습니다.');
          location.href='?page=main-image/list';
        } else {
          alert(res.message || '삭제 중 오류');
        }
      },
      error: function(){ alert('서버 오류'); }
    });
  });
});

function loadItem(){
  $.ajax({
    url: mainImageApiUrl(id),
    type: 'GET',
    headers: buildAuthHeaders(),
    success: function(res){
      console.log('=== API Full Response ===', res);
      if (!res.success) { alert(res.message || '데이터를 불러오지 못했습니다.'); return; }
      const b = res.data || res;
      console.log('=== Extracted Data ===', b);
      $('#title').val(b.title||'');
      $('#main_title').val(b.main_title||'');
      $('#sub_title').val(b.sub_title||'');
      $('#description').summernote('code', b.description || '');
      // 1) URL 필드 먼저 반영
      $('#image_url').val(b.image_url||'');
      $('#video_url').val(b.video_url||'');
      // 2) 레거시 필드 보정
      (function(){
        const legacyImage = b.image || b.file_url || b.url || '';
        if (!$('#image_url').val() && legacyImage) {
          $('#image_url').val(legacyImage);
        }
      })();
      // 3) 기타 필드
      $('#link_url').val(b.link_url||'');
      $('#target').val(b.target||'_self');
      // 4) media_type 결정: DB값 우선(대소문자 무시), 없으면 video_url 우선
      console.log('b.media_type 원본:', b.media_type, 'typeof:', typeof b.media_type);
      console.log('b.video_url:', b.video_url);
      console.log('b.image_url:', b.image_url);
      const mt = (b.media_type ? String(b.media_type).toLowerCase() : '');
      console.log('mt (소문자 변환):', mt);
      const detectedType = (mt === 'video' || mt === 'image') ? mt : ($('#video_url').val() ? 'video' : 'image');
      console.log('최종 detectedType:', detectedType);
      $('input[name="media_type"][value="'+detectedType+'"]').prop('checked', true);
      $('#start_date').val(toLocalInputValue(b.start_date));
      $('#end_date').val(toLocalInputValue(b.end_date));
      $('#sort_order').val(b.sort_order ?? 0);
      $('#is_active').prop('checked', (b.is_active == 1));

      currentMenuPath = b.menu_path || '';
      currentSubCode = (b.sub_code !== undefined && b.sub_code !== null)
        ? String(b.sub_code).padStart(3, '0')
        : '';
      const position = b.position === 'sub' ? 'sub' : 'main';
      $('input[name="position"][value="'+position+'"]').prop('checked', true);
      handlePositionChange();
      updateUploadBoxes();

      renderMediaPreview();
    },
    error: function(){ alert('서버 오류'); }
  });
}

function handlePositionChange(){
  const position = $('input[name="position"]:checked').val();
  if (position === 'sub') {
    $('#subMenuWrap').removeClass('hidden');
    loadTopMenus(currentMenuPath, currentSubCode);
  } else {
    $('#subMenuWrap').addClass('hidden');
    currentSubCode = '';
  }
}

function loadTopMenus(selectedPath, selectedCode){
  const select = $('#menuSelect');
  const targetPath = selectedPath || currentMenuPath;
  const targetCode = selectedCode || currentSubCode;
  if (menuListLoaded) {
    if (targetCode) { select.val(targetCode); }
    return;
  }

  select.html('<option value="">불러오는 중...</option>');
  $.ajax({
    url: '/admin/api/menu/top_levels.php',
    method: 'GET',
    dataType: 'json',
    headers: buildAuthHeaders(),
    success: function(res){
      if (!(res && res.success)) {
        select.html('<option value="">목록 불러오기 실패</option>');
        return;
      }
      const items = res.items || [];
      if (!items.length) {
        select.html('<option value="">등록된 최상위 메뉴가 없습니다.</option>');
      } else {
        const options = items.map(function(item){
          const code = item.mn_code;
          const path = item.mn_path || code;
          return `<option value="${code}" data-path="${path}">${item.mn_name} (${code})</option>`;
        }).join('');
        select.html('<option value="">선택하세요</option>' + options);
      }
      menuListLoaded = true;
      if (targetCode) {
        select.val(targetCode);
      }
    },
    error: function(){
      select.html('<option value="">서버 오류</option>');
    }
  });
}

function toLocalInputValue(dt){
  if (!dt) return '';
  return dt.replace(' ', 'T').slice(0,16);
}

function formToJson($form){
  const data = {};
  $form.serializeArray().forEach(function(i){ data[i.name]=i.value; });
  return data;
}

function renderMediaPreview(){
  const type = $('input[name="media_type"]:checked').val();
  const imageUrl = $('#image_url').val();
  const videoUrl = $('#video_url').val();
  const box = $('#mediaPreview');
  box.empty();
  if (type === 'video') {
    if (videoUrl) {
      box.html(`<video src="${videoUrl}" controls class="rounded" style="width:400px; max-width:100%;" preload="metadata" type="video/mp4"></video>`);
    } else {
      box.text('영상 URL이 비어있습니다. mp4 경로를 입력하거나 업로드하세요.');
    }
  } else { // image
    if (imageUrl) {
      box.html(`<img src="${imageUrl}" alt="미리보기" class="max-h-72 rounded">`);
    } else {
      box.text('이미지 URL이 비어있습니다. 이미지를 입력하거나 업로드하세요.');
    }
  }
}

function updateUploadBoxes(){
  const type = $('input[name="media_type"]:checked').val();
  $('#imageUploadBox').toggleClass('hidden', type !== 'image');
  $('#videoUploadBox').toggleClass('hidden', type !== 'video');
}

function buildAuthHeaders(){
  const headers = {};
  headers['X-API-KEY'] = '<?php echo isset($currentUser) && !empty($currentUser->api_key) ? htmlspecialchars($currentUser->api_key, ENT_QUOTES) : '';?>';
  return headers;
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
