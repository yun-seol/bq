<?php
/**
 * Event Management - Create
 */

$pageTitle = '이벤트 관리';
$pageSubtitle = '이벤트 등록';

include __DIR__ . '/../../includes/header.php';
?>

<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css" rel="stylesheet">

<div class="bg-white shadow rounded-lg p-6 max-w-4xl">
  <div class="flex justify-between items-center mb-6">
    <h2 class="text-xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
    <a href="?page=event/list" class="text-sm text-gray-600 hover:text-gray-900"><i class="fas fa-list mr-1"></i>목록</a>
  </div>

  <form id="eventForm" class="space-y-6">
    <div>
      <label class="block text-sm font-medium text-gray-700">제목<span class="text-red-500">*</span></label>
      <input type="text" name="title" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" required>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <div>
        <label class="block text-sm font-medium text-gray-700">시작일시<span class="text-red-500">*</span></label>
        <input type="datetime-local" name="start_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" required>
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">종료일시<span class="text-red-500">*</span></label>
        <input type="datetime-local" name="end_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" required>
      </div>
    </div>

    <div>
      <label class="block text-sm font-medium text-gray-700">설명</label>
      <textarea id="descEditor" name="description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></textarea>
    </div>

    <div>
      <label class="block text-sm font-medium text-gray-700">내용</label>
      <textarea id="contentEditor" name="content" rows="10" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></textarea>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
      <div class="md:col-span-2">
        <label class="block text-sm font-medium text-gray-700">대표 이미지</label>
        <div class="mt-2 flex items-center gap-2">
          <input id="mainImageInput" type="file" accept="image/*" class="hidden">
          <button type="button" id="btnPickMainImage" class="px-3 py-2 bg-gray-100 rounded text-sm">이미지 선택</button>
          <span class="text-xs text-gray-500">이미지를 선택하면 자동 업로드됩니다.</span>
        </div>
        <div id="mainImageDrop" class="mt-3 border-2 border-dashed border-gray-300 rounded p-6 text-center text-sm text-gray-500">여기에 대표 이미지를 드래그하여 업로드</div>
        <div id="mainImagePreview" class="mt-3 border rounded overflow-hidden hidden">
          <img src="" alt="대표 이미지" class="w-full h-48 object-cover">
        </div>
        <input type="hidden" name="image_url" id="image_url">
      </div>
      <div class="flex flex-col justify-end gap-3">
        <label class="inline-flex items-center"><input type="checkbox" name="is_featured" class="h-4 w-4 text-indigo-600 border-gray-300 rounded"><span class="ml-2 text-sm">상단 고정</span></label>
        <label class="inline-flex items-center"><input type="checkbox" name="is_active" checked class="h-4 w-4 text-indigo-600 border-gray-300 rounded"><span class="ml-2 text-sm">활성</span></label>
      </div>
    </div>

    <div class="pt-5">
      <div class="flex justify-end">
        <a href="?page=event/list" class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50">취소</a>
        <button type="submit" class="ml-3 inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700">저장</button>
      </div>
    </div>
  </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/lang/summernote-ko-KR.min.js"></script>
<script>
$(function(){
  // 에디터 초기화
  $('#descEditor').summernote({
    height: 180,
    lang: 'ko-KR',
    toolbar: [ ['style',['bold','underline','clear']], ['para',['ul','ol','paragraph']], ['insert',['link']] ]
  });
  $('#contentEditor').summernote({
    height: 380,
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
        for (let i=0; i<files.length; i++){
          const file = files[i];
          if(!file || !file.type || !file.type.startsWith('image/')){ alert('이미지 파일만 업로드할 수 있습니다.'); continue; }
          const fd = new FormData(); fd.append('file', file);
          fetch('/admin/api/board/upload.php', { method:'POST', body: fd })
            .then(r=>r.json())
            .then(res=>{
              if(res && res.success && res.file && res.file.url){ $('#contentEditor').summernote('insertImage', res.file.url); }
              else { alert((res && res.error) || '이미지 업로드 실패'); }
            })
            .catch(()=>alert('이미지 업로드 중 오류가 발생했습니다.'));
        }
      }
    }
  });

  $('#eventForm').on('submit', function(e){
    e.preventDefault();
    const data = formToJson($(this));
    data.is_featured = !!data.is_featured ? 1 : 0;
    data.is_active = !!data.is_active ? 1 : 0;
    // 에디터 내용 반영
    data.description = $('#descEditor').summernote('code');
    data.content = $('#contentEditor').summernote('code');

    $.ajax({
      url: '/admin/api/events',
      type: 'POST',
      contentType: 'application/json',
      data: JSON.stringify(data),
      headers: buildAuthHeaders(),
      xhrFields: { withCredentials: true },
      success: function(res){ if (res.success) { alert('저장되었습니다.'); location.href='?page=event/list'; } else { alert(res.message||'저장 중 오류'); } },
      error: function(xhr){ alert('서버 오류: ' + (xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : '')); }
    });
  });

  // 대표 이미지 업로드 UI
  $('#btnPickMainImage').on('click', ()=> $('#mainImageInput').click());
  $('#mainImageInput').on('change', function(){ const f=this.files&&this.files[0]; if(f) uploadMainImage(f); this.value=''; });
  initMainImageDnD();
});

function formToJson($f){ const d={}; $f.serializeArray().forEach(i=>d[i.name]=i.value); return d; }
function buildAuthHeaders(){ const h={}; h['X-API-KEY'] = '<?php echo isset($currentUser) && !empty($currentUser->api_key) ? htmlspecialchars($currentUser->api_key, ENT_QUOTES) : '';?>'; return h; }

// Summernote 이미지 업로드 → 업로드 후 본문에 삽입
function uploadEditorImage(file){
  const fd = new FormData(); fd.append('file', file);
  fetch('/admin/api/board/upload.php', { method:'POST', body: fd })
    .then(r=>r.json())
    .then(res=>{
      if(res && res.success && res.file && res.file.url){ $('#contentEditor').summernote('insertImage', res.file.url); }
      else { alert((res && res.error) || '이미지 업로드 실패'); }
    })
    .catch(()=>alert('이미지 업로드 중 오류가 발생했습니다.'));
}

// 대표 이미지 업로드
function uploadMainImage(file){
  if(!file || !file.type || !file.type.startsWith('image/')){ alert('이미지 파일만 업로드할 수 있습니다.'); return; }
  const fd = new FormData(); fd.append('file', file);
  fetch('/admin/api/board/upload.php', { method:'POST', body: fd })
    .then(r=>r.json())
    .then(res=>{
      if(!(res && res.success && res.file && res.file.url)) { alert((res && res.error) || '대표 이미지 업로드 실패'); return; }
      const url = res.file.url;
      document.getElementById('image_url').value = url;
      const box = document.getElementById('mainImagePreview');
      box.querySelector('img').src = url;
      box.classList.remove('hidden');
    })
    .catch(()=>alert('대표 이미지 업로드 중 오류가 발생했습니다.'));
}

function initMainImageDnD(){
  const dz = document.getElementById('mainImageDrop'); if(!dz) return;
  ['dragenter','dragover','dragleave','drop'].forEach(ev=>dz.addEventListener(ev, e=>{ e.preventDefault(); e.stopPropagation(); }));
  ['dragenter','dragover'].forEach(ev=>dz.addEventListener(ev, ()=>dz.classList.add('bg-gray-50')));
  ['dragleave','drop'].forEach(ev=>dz.addEventListener(ev, ()=>dz.classList.remove('bg-gray-50')));
  dz.addEventListener('drop', e=>{ const files=Array.from(e.dataTransfer.files||[]); if(files[0]) uploadMainImage(files[0]); });
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
