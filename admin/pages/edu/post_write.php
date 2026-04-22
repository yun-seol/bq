<?php
$pageTitle = '교육프로그램 등록';
$pageSubtitle = '교육프로그램 신규 등록';

require_once __DIR__ . '/../../config/config.php';
include __DIR__ . '/../../includes/header.php';
?>
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css" rel="stylesheet">

<div class="bg-gray-50 py-6">
  <div class="mx-auto max-w-5xl space-y-6">
    <header class="bg-white border border-gray-100 rounded-xl shadow-sm p-6">
      <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-semibold text-gray-900"><?php echo $pageTitle; ?></h1>
          <p class="text-sm text-gray-500 mt-1">필요한 정보를 입력하고 대표 이미지 · 썸네일을 손쉽게 등록하세요.</p>
        </div>
        <a href="?page=edu/manage" class="inline-flex items-center gap-2 px-3 py-2 border border-gray-200 text-sm text-gray-600 rounded-lg hover:border-gray-300 hover:text-gray-800">
          <i class="fas fa-list"></i>
          목록으로
        </a>
      </div>
    </header>

    <form id="eduForm" class="space-y-6">
      <section class="bg-white border border-gray-100 rounded-xl shadow-sm p-6 space-y-6">
        <div class="flex items-center justify-between">
          <h2 class="text-sm font-semibold text-gray-800 uppercase tracking-wider">기본 정보</h2>
          <span class="text-xs text-gray-400">필수 항목을 확인해 주세요</span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
          <div class="space-y-2">
            <label class="text-sm font-medium text-gray-700">제목<span class="text-red-500">*</span></label>
            <input type="text" id="title" name="title" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="교육 프로그램 제목" required>
          </div>
          <div class="space-y-2">
            <label class="text-sm font-medium text-gray-700">대상</label>
            <input type="text" id="target" name="target" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="예) 유아, 초등학생, 단체 등">
          </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
          <div class="space-y-2">
            <label class="text-sm font-medium text-gray-700">접수 기간</label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div class="space-y-1">
                <span class="text-xs text-gray-500 uppercase">시작</span>
                <input type="datetime-local" id="apply_start" name="apply_start" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
              </div>
              <div class="space-y-1">
                <span class="text-xs text-gray-500 uppercase">종료</span>
                <input type="datetime-local" id="apply_end" name="apply_end" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
              </div>
            </div>
          </div>
          <div class="space-y-2">
            <label class="text-sm font-medium text-gray-700">운영 기간</label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div class="space-y-1">
                <span class="text-xs text-gray-500 uppercase">시작</span>
                <input type="datetime-local" id="run_start" name="run_start" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
              </div>
              <div class="space-y-1">
                <span class="text-xs text-gray-500 uppercase">종료</span>
                <input type="datetime-local" id="run_end" name="run_end" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
              </div>
            </div>
          </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
          <div class="space-y-2">
            <label class="text-sm font-medium text-gray-700">장소</label>
            <input type="text" id="place" name="place" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="예) 생태학습관 2층">
          </div>
          <div class="space-y-2">
            <label class="text-sm font-medium text-gray-700">이용료</label>
            <input type="text" id="fee" name="fee" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="예) 무료 / 1인 5,000원">
          </div>
        </div>
      </section>

      <section class="bg-white border border-gray-100 rounded-xl shadow-sm p-6 space-y-6">
        <div class="flex items-center justify-between">
          <h2 class="text-sm font-semibold text-gray-800 uppercase tracking-wider">모집 · 접수 정보</h2>
          <span class="text-xs text-gray-400">참가자 모집 관련 설정</span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
          <div class="space-y-2">
            <label class="text-sm font-medium text-gray-700">모집 정원</label>
            <input type="number" id="capacity" name="capacity" min="0" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="숫자만 입력">
          </div>
          <div class="space-y-2">
            <label class="text-sm font-medium text-gray-700">접수 방법</label>
            <select id="apply_method" name="apply_method" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
              <option value="">선택하세요</option>
              <option value="homepage_firstcome">홈페이지 신청 (선착순)</option>
              <option value="homepage_lottery">홈페이지 신청 (추첨)</option>
            </select>
          </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
          <div class="space-y-2">
            <label class="text-sm font-medium text-gray-700">취소 가능 기간</label>
            <input type="datetime-local" id="cancel_until" name="cancel_until" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
          </div>
          <div class="space-y-2">
            <label class="text-sm font-medium text-gray-700">문의 전화</label>
            <input type="text" id="contact_phone" name="contact_phone" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="예) 055-000-0000">
          </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
          <div class="space-y-2">
            <label class="text-sm font-medium text-gray-700">선별 방법</label>
            <input type="text" id="selection_method" name="selection_method" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="예) 선착순, 추첨, 심사 등">
          </div>
          <div class="space-y-2">
            <label class="text-sm font-medium text-gray-700">준비물</label>
            <input type="text" id="materials" name="materials" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="예) 필기도구, 편한 복장 등">
          </div>
        </div>
      </section>

      <section class="bg-white border border-gray-100 rounded-xl shadow-sm p-6 space-y-6">
        <div class="flex items-center justify-between">
          <h2 class="text-sm font-semibold text-gray-800 uppercase tracking-wider">콘텐츠</h2>
          <span class="text-xs text-gray-400">프로그램 소개 및 상세 내용</span>
        </div>
        <div class="space-y-2">
          <label class="text-sm font-medium text-gray-700">간략 소개</label>
          <textarea id="summary" name="summary" rows="3" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 resize-none" placeholder="두세 문장으로 핵심 내용을 요약해 주세요."></textarea>
        </div>
        <div class="space-y-2">
          <label class="text-sm font-medium text-gray-700">상세 소개</label>
          <textarea id="description" name="description" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"></textarea>
          <p class="text-xs text-gray-400">이미지 첨부는 에디터의 업로드 기능을 사용해 주세요.</p>
        </div>
      </section>

      <section class="bg-white border border-gray-100 rounded-xl shadow-sm p-6 space-y-6">
        <div class="flex items-center justify-between">
          <h2 class="text-sm font-semibold text-gray-800 uppercase tracking-wider">이미지 등록</h2>
          <span class="text-xs text-gray-400">대표 이미지와 썸네일을 업로드하세요</span>
        </div>
        <div class="flex flex-col lg:flex-row lg:items-center gap-3">
          <input type="file" id="imageInput" accept="image/*" class="hidden">
          <button type="button" id="btnPickImage" class="inline-flex items-center gap-2 px-4 py-2 border border-gray-200 rounded-lg text-sm text-gray-700 hover:bg-gray-50">
            <i class="far fa-image"></i>
            이미지 선택
          </button>
          <button type="button" id="btnCropThumb" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm disabled:opacity-50" disabled>
            <i class="fas fa-crop"></i>
            썸네일 생성
          </button>
          <p class="text-xs text-gray-400">권장 크기 1200px 이상 · 썸네일은 자르기 도구로 생성하세요.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="p-4 border border-gray-100 rounded-xl">
            <p class="text-xs font-semibold text-gray-500 uppercase">대표 이미지</p>
            <div id="imagePreview" class="mt-2 aspect-video bg-gray-50 rounded-lg flex items-center justify-center text-sm text-gray-400">이미지를 선택하세요</div>
          </div>
          <div class="p-4 border border-gray-100 rounded-xl">
            <p class="text-xs font-semibold text-gray-500 uppercase">썸네일</p>
            <div id="thumbPreview" class="mt-2 aspect-square bg-gray-50 rounded-lg flex items-center justify-center text-sm text-gray-400">썸네일을 생성하세요</div>
          </div>
        </div>
        <input type="hidden" id="image_url" name="image_url">
        <input type="hidden" id="thumbnail_url" name="thumbnail_url">
      </section>

      <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 pt-2">
        <p class="text-xs text-gray-400">등록 완료 시 교육 프로그램 목록에서 즉시 확인할 수 있습니다.</p>
        <div class="flex gap-2">
          <a href="?page=edu/manage" class="inline-flex items-center gap-2 px-4 py-2 border border-gray-200 rounded-lg text-sm text-gray-600 hover:border-gray-300">취소</a>
          <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700">
            <i class="fas fa-save"></i>
            등록하기
          </button>
        </div>
      </div>
    </form>
  </div>
</div>

<!-- Crop Modal -->
<div id="cropModal" class="fixed inset-0 bg-black bg-opacity-60 hidden z-50 items-center justify-center">
  <div class="bg-white rounded-lg shadow-lg max-w-4xl w-full mx-4">
    <div class="flex items-center justify-between px-4 py-3 border-b">
      <h3 class="text-lg font-semibold">썸네일 자르기</h3>
      <button type="button" id="cropClose" class="text-gray-500 hover:text-gray-700 text-2xl leading-none">&times;</button>
    </div>
    <div class="p-4">
      <div class="aspect-video bg-black/5 flex items-center justify-center">
        <img id="cropImage" src="" alt="Crop" class="max-h-[70vh] mx-auto">
      </div>
      <div class="mt-4 flex flex-wrap gap-2 text-sm">
        <span class="text-gray-600">비율:</span>
        <button type="button" class="ratio-btn px-3 py-1 rounded border border-indigo-500 bg-indigo-500 text-white" data-ratio="1:1">1:1</button>
        <button type="button" class="ratio-btn px-3 py-1 rounded border border-gray-300 text-gray-700" data-ratio="4:3">4:3</button>
        <button type="button" class="ratio-btn px-3 py-1 rounded border border-gray-300 text-gray-700" data-ratio="16:9">16:9</button>
      </div>
    </div>
    <div class="flex justify-end gap-2 px-4 py-3 border-t">
      <button type="button" id="cropCancel" class="px-4 py-2 bg-white border border-gray-300 rounded">취소</button>
      <button type="button" id="cropApply" class="px-4 py-2 bg-indigo-600 text-white rounded">썸네일 생성</button>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/lang/summernote-ko-KR.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js"></script>
<script>
const state = {
  imageUrl: '',
  imagePath: '',
  thumbUrl: '',
  cropper: null,
  cropRatio: '1:1'
};

$(function(){
  $('#description').summernote({
    height: 350,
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
        for (let i=0; i<files.length; i++) uploadEditorImage(files[i]);
      }
    }
  });

  document.getElementById('btnPickImage').addEventListener('click', ()=> document.getElementById('imageInput').click());
  document.getElementById('imageInput').addEventListener('change', onImageSelected);
  document.getElementById('btnCropThumb').addEventListener('click', openCropModal);
  document.getElementById('cropClose').addEventListener('click', closeCropModal);
  document.getElementById('cropCancel').addEventListener('click', closeCropModal);
  document.getElementById('cropApply').addEventListener('click', applyCrop);
  document.querySelectorAll('.ratio-btn').forEach(btn=>btn.addEventListener('click', changeRatio));

  document.getElementById('eduForm').addEventListener('submit', submitForm);
});

function uploadEditorImage(file){
  const fd = new FormData();
  fd.append('file', file);
  fetch('/admin/api/board/upload.php',{method:'POST',body:fd})
    .then(r=>r.json())
    .then(res=>{
      if(res && res.success){
        $('#description').summernote('insertImage', res.file.url);
      } else {
        alert(res.error || '이미지 업로드 실패');
      }
    }).catch(()=>alert('이미지 업로드 중 오류가 발생했습니다.'));
}

function onImageSelected(e){
  const file = e.target.files[0];
  if(!file) return;
  if(!file.type.startsWith('image/')){ alert('이미지 파일만 업로드할 수 있습니다.'); return; }
  const fd = new FormData();
  fd.append('file', file);
  fetch('/admin/api/board/upload.php',{method:'POST',body:fd})
    .then(r=>r.json())
    .then(res=>{
      if(!(res && res.success)){ alert(res.error || '업로드 실패'); return; }
      state.imageUrl = res.file.url;
      state.imagePath = res.file.url; // crop API는 URL 사용 가능
      document.getElementById('image_url').value = state.imageUrl;
      document.getElementById('imagePreview').innerHTML = `<img src="${state.imageUrl}" alt="대표 이미지" class="w-full h-full object-cover rounded">`;
      document.getElementById('btnCropThumb').disabled = false;
      document.getElementById('thumbPreview').innerHTML = '썸네일을 생성하세요';
      document.getElementById('thumbnail_url').value = '';
    })
    .catch(()=>alert('이미지 업로드 중 오류가 발생했습니다.'));
}

function openCropModal(){
  if(!state.imageUrl){ alert('먼저 이미지를 업로드하세요.'); return; }
  const modal = document.getElementById('cropModal');
  modal.classList.remove('hidden');
  modal.classList.add('flex');
  const img = document.getElementById('cropImage');
  img.src = state.imageUrl + '?_=' + Date.now();
  if(state.cropper){ state.cropper.destroy(); }
  state.cropper = new Cropper(img, { aspectRatio: ratioToNumber(state.cropRatio), viewMode: 1 });
}

function closeCropModal(){
  const modal = document.getElementById('cropModal');
  modal.classList.add('hidden');
  modal.classList.remove('flex');
  if(state.cropper){ state.cropper.destroy(); state.cropper = null; }
}

function changeRatio(e){
  const btn = e.currentTarget;
  const ratio = btn.dataset.ratio;
  state.cropRatio = ratio;
  document.querySelectorAll('.ratio-btn').forEach(b=>{
    if(b === btn){ b.classList.add('bg-indigo-500','text-white','border-indigo-500'); b.classList.remove('text-gray-700','border-gray-300'); }
    else { b.classList.remove('bg-indigo-500','text-white','border-indigo-500'); b.classList.add('text-gray-700','border-gray-300'); }
  });
  if(state.cropper){ state.cropper.setAspectRatio(ratioToNumber(ratio)); }
}

function ratioToNumber(r){
  if(r === '4:3') return 4/3;
  if(r === '16:9') return 16/9;
  return 1;
}

function applyCrop(){
  if(!state.cropper){ alert('크롭 도구가 초기화되지 않았습니다.'); return; }
  const data = state.cropper.getData(true);
  fetch('/admin/api/board/crop_thumbnail.php',{
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({
      image_url: state.imagePath,
      x: Math.round(data.x),
      y: Math.round(data.y),
      width: Math.round(data.width),
      height: Math.round(data.height),
      ratio: state.cropRatio
    })
  }).then(r=>r.json()).then(res=>{
    if(!(res && res.success)){
      alert(res.message || '썸네일 생성 실패');
      return;
    }
    const thumb = res.thumb_url;
    state.thumbUrl = thumb;
    document.getElementById('thumbnail_url').value = thumb;
    document.getElementById('thumbPreview').innerHTML = `<img src="${thumb}" alt="썸네일" class="w-full h-full object-cover rounded">`;
    closeCropModal();
  }).catch(()=>alert('썸네일 생성 중 오류가 발생했습니다.'));
}

function submitForm(e){
  e.preventDefault();
  const payload = buildPayload();
  if(!payload.title){ alert('제목을 입력하세요.'); return; }
  if(!payload.image_url){ alert('대표 이미지를 등록하세요.'); return; }
  if(!payload.thumbnail_url){ alert('썸네일을 생성하세요.'); return; }
  fetch('/admin/api/edu/create.php',{
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify(payload)
  }).then(r=>r.json()).then(res=>{
    if(res && res.success){
      alert('등록되었습니다. 회차 관리를 위해 상세 수정 화면으로 이동합니다.');
      location.href = '?page=edu/post_edit&id=' + res.id;
    } else {
      alert(res.error || '등록 중 오류가 발생했습니다.');
    }
  }).catch(()=>alert('서버 오류가 발생했습니다.'));
}

function buildPayload(){
  const getVal = id => document.getElementById(id).value;
  const dt = id => {
    const v = getVal(id);
    return v ? v.replace('T',' ') + ':00'.slice(0,6) : null;
  };
  const toDateTime = id => {
    const v = getVal(id);
    if(!v) return null;
    const hasSeconds = v.length > 16;
    return hasSeconds ? v.replace('T',' ') : v.replace('T',' ') + ':00';
  };
  const payload = {
    title: getVal('title').trim(),
    target: getVal('target').trim() || null,
    apply_start: toDateTime('apply_start'),
    apply_end: toDateTime('apply_end'),
    place: getVal('place').trim() || null,
    fee: getVal('fee').trim() || null,
    capacity: getVal('capacity') ? parseInt(getVal('capacity'), 10) : null,
    run_start: toDateTime('run_start'),
    run_end: toDateTime('run_end'),
    apply_method: getVal('apply_method') || null,
    cancel_until: toDateTime('cancel_until'),
    contact_phone: getVal('contact_phone').trim() || null,
    selection_method: getVal('selection_method').trim() || null,
    summary: getVal('summary').trim() || null,
    materials: getVal('materials').trim() || null,
    description: $('#description').summernote('code'),
    image_url: getVal('image_url'),
    thumbnail_url: getVal('thumbnail_url')
  };
  return payload;
}
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
