<?php
/**
 * Board Post - Write (with WYSIWYG editor)
 */

$pageTitle = '게시글 작성';
$pageSubtitle = '에디터를 사용하여 게시글을 작성합니다.';

require_once __DIR__ . '/../../config/config.php';
// Determine board table from ?table param
$__tblParam = isset($_GET['table']) ? preg_replace('/[^a-zA-Z0-9_]/','', (string)$_GET['table']) : '';
$__targetTable = ($__tblParam !== '') ? ((defined('BOARD_PREFIX')?BOARD_PREFIX:'') . $__tblParam . '_board') : '';

include __DIR__ . '/../../includes/header.php';
?>

<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css" rel="stylesheet">
<style>
  .note-editor.note-frame { border-color: #e5e7eb; }
</style>
<!-- Cropper.js for Instagram-like cropping -->
<link href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css" rel="stylesheet">

<div class="bg-white shadow-sm rounded-2xl p-6 max-w-5xl">
  <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between mb-6">
    <div>
      <p class="text-xs uppercase tracking-[0.2em] text-indigo-500">게시판 관리</p>
      <h2 class="text-2xl font-semibold text-gray-900 mt-1"><?php echo $pageSubtitle; ?></h2>
      <p class="text-sm text-gray-500 mt-2">게시글의 기본 정보와 콘텐츠를 작성하고, 필요 시 첨부파일을 추가하세요.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <a href="?page=board/manage<?php echo $__tblParam!==''?('&table='.urlencode($__tblParam)) : ''; ?>" class="inline-flex items-center gap-2 px-3 py-2 rounded-md border border-gray-200 text-sm text-gray-600 hover:bg-gray-50"><i class="fas fa-list"></i> 목록으로</a>
      <a href="?page=board/manage<?php echo $__tblParam!==''?('&table='.urlencode($__tblParam)) : ''; ?>&preview=1" class="inline-flex items-center gap-2 px-3 py-2 rounded-md border border-indigo-200 bg-indigo-50 text-sm text-indigo-600 hover:bg-indigo-100"><i class="fas fa-eye"></i> 미리보기</a>
    </div>
  </div>

  <div class="rounded-xl border border-dashed border-indigo-200 bg-indigo-50/50 p-4 mb-6">
    <div class="flex gap-3">
      <div class="flex h-10 w-10 items-center justify-center rounded-full bg-indigo-100 text-indigo-600"><i class="fas fa-lightbulb"></i></div>
      <div class="text-sm text-indigo-900 leading-relaxed">
        <p class="font-semibold">에디터 이미지는 자동으로 썸네일 생성 모달이 표시됩니다.</p>
        <p class="mt-1">게시판별 규칙(비밀글, 공지 등)을 필요에 따라 체크하고, 첨부파일은 Drag & Drop으로 빠르게 추가하세요.</p>
      </div>
    </div>
  </div>

  <form id="postForm" class="space-y-10">
    <section class="space-y-4">
      <div class="flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900">기본 정보</h3>
        <span class="text-xs text-gray-400">필수 항목을 확인하세요</span>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
          <label class="block text-sm font-medium text-gray-700">게시판명<span class="text-red-500">*</span></label>
          <input type="text" id="table" name="table" value="<?php echo htmlspecialchars($__targetTable, ENT_QUOTES); ?>" placeholder="게시판명" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 bg-gray-50" readonly>
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">제목</label>
          <input type="text" id="wr_subject" name="wr_subject" placeholder="제목을 입력하세요" value="" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">작성자</label>
          <input type="text" id="wr_name" name="wr_name" placeholder="작성자 이름" value="" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
        </div>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <label class="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 hover:bg-gray-50">
          <input type="checkbox" id="secret" name="secret" class="h-4 w-4 text-indigo-600 border-gray-300 rounded">
          <span class="text-sm text-gray-700">비밀글로 등록</span>
        </label>
        <label class="inline-flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 hover:bg-gray-50">
          <input type="checkbox" id="notice" name="notice" class="h-4 w-4 text-indigo-600 border-gray-300 rounded">
          <span class="text-sm text-gray-700">공지로 고정</span>
        </label>
      </div>
    </section>

    <section class="space-y-4">
      <div class="flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900">콘텐츠</h3>
        <span class="text-xs text-gray-400">썸머노트 에디터를 활용하세요</span>
      </div>
      <div class="rounded-xl border border-gray-100 bg-gray-50/70 p-4">
        <label class="block text-sm font-medium text-gray-700 mb-2">내용<span class="text-red-500">*</span></label>
        <textarea id="wr_content" name="wr_content" class="block w-full rounded-md border-gray-300 shadow-sm" rows="12" required></textarea>
        <p class="text-xs text-gray-500 mt-2">이미지/파일 업로드 시 에디터 툴바의 이미지 버튼을 사용하세요. 업로드 후 썸네일 생성 옵션이 제공됩니다.</p>
      </div>
      <div id="generatedThumbs" class="hidden rounded-xl border border-dashed border-indigo-200 bg-white p-4">
        <div class="flex items-center justify-between mb-3">
          <h4 class="text-sm font-semibold text-gray-900">생성된 썸네일 (리스트/최근 게시물용)</h4>
          <span class="text-xs text-gray-400">필요한 URL을 복사해 자유롭게 활용하세요</span>
        </div>
        <div id="generatedThumbsGrid" class="grid grid-cols-1 md:grid-cols-3 gap-3"></div>
      </div>
    </section>

    <section class="space-y-4">
      <div class="flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900">첨부파일</h3>
        <span class="text-xs text-gray-400">이미지는 에디터 이미지 업로드를 이용하세요</span>
      </div>
      <div class="rounded-xl border border-gray-100 bg-white p-4 space-y-4">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
          <div class="flex items-center gap-3">
            <input id="attachInput" type="file" multiple class="hidden" accept=".mp4,.webm,.ogg,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.hwp,.ppts">
            <button type="button" id="attachPickBtn" class="inline-flex items-center gap-2 px-3 py-2 rounded-md border border-gray-200 bg-gray-50 text-sm text-gray-700 hover:bg-gray-100">
              <i class="fas fa-paperclip"></i> 파일 선택
            </button>
            <span class="text-xs text-gray-500">문서/동영상 등 다중 선택 가능</span>
          </div>
          <div class="text-xs text-gray-400" id="attachLimitsInfo"></div>
        </div>
        <div id="attachDropzone" class="p-6 border-2 border-dashed border-gray-300 rounded-xl text-center text-sm text-gray-500 hover:border-indigo-300 transition">여기에 파일을 끌어다 놓으세요 (Drag & Drop 지원)</div>
        <div id="attachList" class="grid grid-cols-1 md:grid-cols-2 gap-3"></div>
      </div>
    </section>

    <div class="flex flex-col gap-3 pt-4 border-t border-gray-100 md:flex-row md:justify-end md:items-center">
      <p class="text-xs text-gray-400 md:flex-1">작성 중 자동 저장이 지원되지 않습니다. 작성 완료 후 즉시 등록하세요.</p>
      <div class="flex gap-2 md:justify-end">
        <a href="?page=board/manage<?php echo $__tblParam!==''?('&table='.urlencode($__tblParam)) : ''; ?>" class="inline-flex items-center justify-center px-4 py-2 rounded-md border border-gray-200 bg-white text-sm font-medium text-gray-600 hover:bg-gray-50">취소</a>
        <button type="submit" class="inline-flex items-center justify-center px-4 py-2 rounded-md border border-transparent bg-indigo-600 text-sm font-medium text-white shadow hover:bg-indigo-700"><i class="fas fa-save mr-2"></i>등록</button>
      </div>
    </div>
  </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/lang/summernote-ko-KR.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js"></script>
<!-- Crop Modal -->
<div id="cropModal" class="fixed inset-0 hidden items-center justify-center z-50">
  <div class="absolute inset-0 bg-black bg-opacity-50"></div>
  <div class="relative bg-white rounded-lg shadow-lg max-w-3xl w-full mx-4">
    <div class="flex items-center justify-between p-4 border-b">
      <h3 class="text-lg font-semibold">썸네일 자르기</h3>
      <button type="button" id="cropCloseBtn" class="text-gray-500 hover:text-gray-700">&times;</button>
    </div>
    <div class="p-4">
      <div class="w-full">
        <img id="cropImage" src="" alt="Crop" style="max-height:60vh; display:block; margin:0 auto;">
      </div>
      <div class="mt-3 flex items-center gap-2 text-sm">
        <span class="text-gray-600">비율 선택:</span>
        <button type="button" data-ratio="1:1" class="ratio-btn bg-indigo-600 text-white px-2 py-1 rounded text-xs">1:1</button>
        <button type="button" data-ratio="4:3" class="ratio-btn bg-gray-100 hover:bg-gray-200 text-gray-800 px-2 py-1 rounded text-xs">4:3</button>
        <button type="button" data-ratio="16:9" class="ratio-btn bg-gray-100 hover:bg-gray-200 text-gray-800 px-2 py-1 rounded text-xs">16:9</button>
      </div>
      <p class="text-xs text-gray-500 mt-2">이미지 영역을 드래그/확대하여 선택한 비율로 조정한 뒤, "자르기 적용"을 눌러주세요.</p>
      <div id="thumbChoices" class="mt-4 hidden">
        <div class="grid grid-cols-3 gap-3">
          <div class="text-center">
            <div class="text-xs mb-1">1:1</div>
            <img id="thumbPrev11" src="" alt="1:1" class="w-full h-auto border rounded">
            <button type="button" id="copy11Btn" class="mt-2 text-xs bg-gray-100 hover:bg-gray-200 px-2 py-1 rounded">1:1 URL 복사</button>
          </div>
          <div class="text-center">
            <div class="text-xs mb-1">4:3</div>
            <img id="thumbPrev43" src="" alt="4:3" class="w-full h-auto border rounded">
            <button type="button" id="copy43Btn" class="mt-2 text-xs bg-gray-100 hover:bg-gray-200 px-2 py-1 rounded">4:3 URL 복사</button>
          </div>
          <div class="text-center">
            <div class="text-xs mb-1">16:9</div>
            <img id="thumbPrev169" src="" alt="16:9" class="w-full h-auto border rounded">
            <button type="button" id="copy169Btn" class="mt-2 text-xs bg-gray-100 hover:bg-gray-200 px-2 py-1 rounded">16:9 URL 복사</button>
          </div>
        </div>
        <div class="mt-3 text-right text-xs text-gray-500">썸네일은 리스트/최근게시물용입니다. 에디터에는 원본 이미지만 삽입됩니다.</div>
      </div>
    </div>
    <div class="flex justify-end gap-2 p-4 border-t">
      <button type="button" id="useOriginalBtn" class="bg-gray-100 hover:bg-gray-200 text-gray-800 px-4 py-2 rounded">원본 사용</button>
      <button type="button" id="cropApplyBtn" class="bg-indigo-600 hover:bg-indigo-700 text-white px-4 py-2 rounded">자르기 적용</button>
    </div>
  </div>
  <!-- loader -->
  <div id="cropLoading" class="hidden absolute inset-0 flex items-center justify-center">
    <div class="bg-white bg-opacity-90 p-4 rounded shadow">처리 중...</div>
  </div>
  
</div>
<script>
$(function(){
  // Initialize Summernote
  $('#wr_content').summernote({
    height: 400,
    lang: 'ko-KR',
    toolbar: [
      ['style', ['style']],
      ['font', ['bold', 'underline', 'clear']],
      ['color', ['color']],
      ['para', ['ul', 'ol', 'paragraph']],
      ['insert', ['picture', 'link', 'video']],
      ['view', ['fullscreen', 'codeview']]
    ],
    callbacks: {
      onImageUpload: function(files){
        for (let i=0; i<files.length; i++) uploadEditorFile(files[i]);
      }
    }
  });

  // Attachments UI
  document.getElementById('attachPickBtn').addEventListener('click', function(){
    document.getElementById('attachInput').click();
  });
  document.getElementById('attachInput').addEventListener('change', function(e){
    const files = Array.from(e.target.files || []);
    files.forEach(f => uploadAttachmentFile(f));
    // reset for same selection again
    e.target.value = '';
  });

  // Drag & Drop 업로더
  const drop = document.getElementById('attachDropzone');
  if (drop) {
    ['dragenter','dragover'].forEach(evt=>{
      drop.addEventListener(evt, function(e){ e.preventDefault(); e.stopPropagation(); drop.classList.add('border-indigo-400','bg-indigo-50'); });
    });
    ;['dragleave','dragend','drop'].forEach(evt=>{
      drop.addEventListener(evt, function(e){ e.preventDefault(); e.stopPropagation(); drop.classList.remove('border-indigo-400','bg-indigo-50'); });
    });
    drop.addEventListener('drop', function(e){
      const dt = e.dataTransfer; const files = dt ? Array.from(dt.files||[]) : [];
      files.forEach(f => uploadAttachmentFile(f));
    });
  }

  function uploadAttachmentFile(file){
    // 개수 제한
    if (attachments.length >= MAX_FILES) { alert('최대 업로드 개수를 초과했습니다.'); return; }
    // 이미지 금지 및 확장자 제한
    const name = file.name || '';
    const ext = name.includes('.') ? name.split('.').pop().toLowerCase() : '';
    if (imageExts.includes(ext)) { alert('이미지는 첨부가 아닌 에디터 이미지 업로드를 사용해 주세요.'); return; }
    if (!allowedAll.includes(ext)) { alert('허용되지 않는 확장자입니다: ' + ext); return; }
    // 파일 크기 제한
    const sizeMB = (file.size || 0) / (1024*1024);
    if (sizeMB > MAX_FILE_SIZE_MB) { alert('파일 크기가 너무 큽니다. 최대 ' + MAX_FILE_SIZE_MB + 'MB'); return; }
    const fd = new FormData();
    fd.append('file', file);
    fetch('/admin/api/board/upload.php', { method:'POST', body: fd })
      .then(r=>r.json())
      .then(data=>{
        if (!(data && data.success && data.file)) { alert('첨부 업로드 실패'); return; }
        const f = data.file;
        const ext = (f.ext||'').toLowerCase();
        const videoExts = ['mp4','webm','ogg'];
        let type = videoExts.includes(ext) ? 'video' : 'file';
        const att = {
          type: type,
          original_name: f.original_name || file.name,
          file_path: f.url,
          file_size: f.size || file.size || 0,
          mime_type: f.mime || '',
          // 이미지 관련 필드 제거 (첨부에는 이미지 금지)
          sort_order: attachments.length
        };
        attachments.push(att);
        renderAttachments();
      })
      .catch(()=> alert('첨부 업로드 중 오류가 발생했습니다.'));
  }

  function renderAttachments(){
    const wrap = document.getElementById('attachList');
    if (!wrap) return;
    wrap.innerHTML = '';
    attachments.forEach((att, idx)=>{
      const isImg = att.type === 'image';
      const card = document.createElement('div');
      card.className = 'border rounded p-3 flex gap-3 items-start';
      const preview = isImg ? `<img src="${att.thumbnail_path || att.file_path}" class="w-20 h-20 object-cover rounded border">` : `<div class="w-20 h-20 rounded border bg-gray-50 flex items-center justify-center text-xs text-gray-500">${att.type.toUpperCase()}</div>`;
      card.innerHTML = `
        ${preview}
        <div class="flex-1 text-sm">
          <div class="font-medium text-gray-800 truncate" title="${att.original_name}">${att.original_name}</div>
          <div class="text-xs text-gray-500 break-all">${att.file_path}</div>
          <div class="text-xs text-gray-500 mt-1">${att.mime_type || ''} ${att.file_size?(' · '+att.file_size+' bytes'):''}</div>
          <label class="mt-2 inline-flex items-center gap-2 text-xs">
            <input type="checkbox" class="rep-check" data-idx="${idx}" ${att.is_thumbnail? 'checked':''}>
            <span>대표 이미지로 지정</span>
          </label>
        </div>
        <div>
          <button type="button" data-idx="${idx}" class="btn-remove-att text-xs bg-red-50 hover:bg-red-100 text-red-700 px-2 py-1 rounded">삭제</button>
        </div>`;
      wrap.appendChild(card);
    });
    wrap.querySelectorAll('.btn-remove-att').forEach(btn=>{
      btn.addEventListener('click', function(){
        const i = parseInt(this.getAttribute('data-idx'));
        if (isNaN(i)) return;
        attachments.splice(i,1);
        // 재정렬 sort_order
        attachments.forEach((a, j)=> a.sort_order = j);
        renderAttachments();
      });
    });
    // 대표 이미지 로직 제거 (첨부에는 이미지 허용하지 않음)
  }
});

  function uploadEditorFile(file){
    const fd = new FormData();
    fd.append('file', file);
    fetch('/admin/api/board/upload.php', { method:'POST', body: fd })
      .then(r=>r.json())
      .then(data=>{
        if (data.success && data.file && data.file.url) {
          // 원본 이미지를 에디터 본문에 삽입
          $('#wr_content').summernote('insertImage', data.file.url);
          // 썸네일(리스트/최근게시물용) 생성을 위해 크롭 모달 오픈
          openCropModal(data.file.url, data.file.thumb_url || null);
        } else {
          alert('업로드 실패: ' + (data.error || '알 수 없는 오류'));
        }
      })
      .catch(()=> alert('업로드 중 오류가 발생했습니다.'));
  }

  // Cropper state
  let cropper = null;
  let currentUploadUrl = '';
  let lastThumbs = null;
  let selectedRatio = '1:1';
  // Attachments state
  const attachments = [];
  const BOARD_TABLE_SIMPLE = '<?php echo $__tblParam; ?>';
  const MAX_FILES = 20; // 업로드 가능한 최대 파일 개수
  const MAX_FILE_SIZE_MB = 50; // 파일당 최대 크기 (MB)
  const imageExts     = ['jpg','jpeg','png','gif','webp']; // 첨부 영역 금지
  const allowedVideos = ['mp4','webm','ogg'];
  const allowedDocs   = ['pdf','doc','docx','xls','xlsx','ppt','pptx','txt','hwp','ppts'];
  const allowedAll    = [...allowedVideos, ...allowedDocs];
  // 안내 표시
  (function(){
    const el = document.getElementById('attachLimitsInfo');
    if (el) el.textContent = `최대 ${MAX_FILES}개, 파일당 ${MAX_FILE_SIZE_MB}MB 이하, 허용 확장자: ${allowedAll.join(', ')}`;
  })();

  function openCropModal(imageUrl, initialThumb){
    currentUploadUrl = imageUrl;
    const modal = document.getElementById('cropModal');
    const img = document.getElementById('cropImage');
    // Show modal
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    // Reset previous cropper
    if (cropper) { cropper.destroy(); cropper = null; }
    img.src = imageUrl;
    // Wait for image render
    img.onload = function(){
      cropper = new Cropper(img, {
        aspectRatio: 1,
        viewMode: 1,
        autoCropArea: 0.9,
        dragMode: 'move',
        background: false,
        movable: true,
        zoomable: true,
        rotatable: false,
        scalable: false,
      });
    };
  }

  function closeCropModal(){
    const modal = document.getElementById('cropModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    if (cropper) { cropper.destroy(); cropper = null; }
    currentUploadUrl = '';
  }

  // Ratio button handling
  document.querySelectorAll('.ratio-btn').forEach(btn => {
    btn.addEventListener('click', function(){
      document.querySelectorAll('.ratio-btn').forEach(b=>{
        b.classList.remove('bg-indigo-600','text-white');
        b.classList.add('bg-gray-100','text-gray-800');
      });
      this.classList.remove('bg-gray-100','text-gray-800');
      this.classList.add('bg-indigo-600','text-white');
      selectedRatio = this.getAttribute('data-ratio');
      // Apply ratio to cropper
      if (cropper) {
        if (selectedRatio === '1:1') cropper.setAspectRatio(1);
        else if (selectedRatio === '4:3') cropper.setAspectRatio(4/3);
        else if (selectedRatio === '16:9') cropper.setAspectRatio(16/9);
      }
    });
  });

  document.getElementById('cropCloseBtn').addEventListener('click', closeCropModal);
  document.getElementById('useOriginalBtn').addEventListener('click', function(){
    // 원본 이미지는 이미 본문에 삽입됨. 모달만 닫기
    closeCropModal();
  });
  document.getElementById('cropApplyBtn').addEventListener('click', function(){
    if (!cropper || !currentUploadUrl) return;
    const data = cropper.getData(true); // get {x,y,width,height}
    // Call crop API
    const payload = {
      image_url: currentUploadUrl,
      x: Math.round(data.x),
      y: Math.round(data.y),
      width: Math.round(data.width),
      height: Math.round(data.height),
      out_w: 400,
      out_h: 400,
      ratio: selectedRatio,
      all: true
    };
    const loading = document.getElementById('cropLoading');
    loading.classList.remove('hidden');
    fetch('/admin/api/board/crop_thumbnail.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    })
    .then(r=>r.json())
    .then(res=>{
      loading.classList.add('hidden');
      if (res && res.success && (res.thumbs || res.thumb_url)) {
        // 성공 시 모달 닫기 및 안내
        lastThumbs = res.thumbs || { '1:1': res.thumb_url };
        closeCropModal();
        alert('썸네일 생성이 완료되었습니다. (리스트/최근게시물용)');
        // 에디터 하단 결과 영역에 출력
        renderGeneratedThumbs(lastThumbs);
      } else {
        console.error('Crop response error:', res);
        alert('크롭 실패: ' + (res && res.message ? res.message : '알 수 없는 오류'));
      }
    })
    .catch(err=>{
      loading.classList.add('hidden');
      console.error('Crop request failed:', err);
      alert('크롭 요청 중 오류');
    });
  });

  // URL 복사 핸들러
  function copyToClipboard(text){
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(()=> alert('URL이 복사되었습니다.')).catch(()=> window.prompt('아래 URL을 복사하세요:', text));
    } else {
      window.prompt('아래 URL을 복사하세요:', text);
    }
  }
  document.getElementById('copy11Btn').addEventListener('click', function(){ if (lastThumbs && lastThumbs['1:1']) copyToClipboard(lastThumbs['1:1']); });
  document.getElementById('copy43Btn').addEventListener('click', function(){ if (lastThumbs && lastThumbs['4:3']) copyToClipboard(lastThumbs['4:3']); });
  document.getElementById('copy169Btn').addEventListener('click', function(){ if (lastThumbs && lastThumbs['16:9']) copyToClipboard(lastThumbs['16:9']); });

  // 생성된 썸네일을 에디터 아래 결과 영역에 렌더링
  function renderGeneratedThumbs(thumbMap){
    const wrap = document.getElementById('generatedThumbs');
    const grid = document.getElementById('generatedThumbsGrid');
    if (!wrap || !grid) return;
    grid.innerHTML = '';
    const order = ['1:1','4:3','16:9'];
    order.forEach(ratio => {
      const url = thumbMap[ratio];
      if (!url) return;
      const col = document.createElement('div');
      col.className = 'border rounded p-2';
      col.innerHTML = `
        <div class="text-xs text-gray-600 mb-1">${ratio}</div>
        <img src="${url}" alt="${ratio}" class="w-full h-auto border rounded">
        <div class="mt-2 text-xs break-all">${url}</div>
        <div class="mt-2 text-right">
          <button type="button" data-url="${url}" class="copyThumbUrl text-xs bg-gray-100 hover:bg-gray-200 px-2 py-1 rounded">URL 복사</button>
        </div>`;
      grid.appendChild(col);
    });
    wrap.classList.remove('hidden');
    // 버튼 이벤트 바인딩
    grid.querySelectorAll('.copyThumbUrl').forEach(btn => {
      btn.addEventListener('click', function(){
        const u = this.getAttribute('data-url');
        if (u) copyToClipboard(u);
      });
    });
  }

  $('#postForm').on('submit', function(e){
    e.preventDefault();
    const table = $('#table').val().trim();
    if (!table) { alert('테이블명이 비어 있습니다. 게시판에서 진입했는지 확인하세요.'); return; }

    const payload = new FormData();
    payload.append('table', table);
    // 현재 보드 스키마에 맞춰 매핑: subject, name, content, author, status, created_at
    payload.append('data', JSON.stringify({
      subject: $('#wr_subject').val(),
      content: $('#wr_content').summernote('code'),
      name: $('#wr_name').val(),
      author: $('#wr_name').val(),
      status: 'published',
      created_at: new Date().toISOString().slice(0, 19).replace('T', ' ')
    }));

    // Create new post
    fetch('/admin/api/board/create.php', { method:'POST', body: payload })
      .then(r=>r.json())
      .then(res=>{
        if (!res || !res.success || !res.id) { alert((res && res.error) || '등록 중 오류'); return; }
        const newId = res.id;
        if (attachments.length > 0) {
          const body = { table_name: BOARD_TABLE_SIMPLE, post_id: parseInt(newId), attachments };
          return fetch('/admin/api/board/save_attachments.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body)
          }).then(r=>r.json()).then(attRes=>{
            if (!(attRes && attRes.success)) { alert('첨부 저장 중 일부 오류가 발생했을 수 있습니다.'); }
            alert('등록되었습니다.');
            location.href='?page=board/manage<?php echo $__tblParam!==''?('&table='.urlencode($__tblParam)) : ''; ?>';
          });
        } else {
          alert('등록되었습니다.');
          location.href='?page=board/manage<?php echo $__tblParam!==''?('&table='.urlencode($__tblParam)) : ''; ?>';
        }
      })
      .catch(()=> alert('서버 오류'));
  });
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
