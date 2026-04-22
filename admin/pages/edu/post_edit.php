<?php
$pageTitle = '교육프로그램 수정';
$pageSubtitle = '교육프로그램 정보를 수정합니다.';

require_once __DIR__ . '/../../config/config.php';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
  header('Location: ?page=edu/manage');
  exit;
}
include __DIR__ . '/../../includes/header.php';
?>
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css" rel="stylesheet">

<div class="bg-gray-50 py-6">
  <div class="mx-auto max-w-5xl space-y-6">
    <header class="bg-white border border-gray-100 rounded-xl shadow-sm p-6">
      <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
        <div>
          <h1 class="text-2xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h1>
          <p class="text-sm text-gray-500 mt-1">필수 정보를 수정하고 대표 이미지 · 썸네일까지 한 번에 관리하세요.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <a href="?page=edu/view&id=<?php echo $id; ?>" class="inline-flex items-center gap-2 px-3 py-2 border border-gray-200 text-sm text-gray-600 rounded-lg hover:border-gray-300 hover:text-gray-800">
            <i class="fas fa-eye"></i>
            상세 보기
          </a>
          <a href="?page=edu/manage" class="inline-flex items-center gap-2 px-3 py-2 border border-gray-200 text-sm text-gray-600 rounded-lg hover:border-gray-300 hover:text-gray-800">
            <i class="fas fa-list"></i>
            목록으로
          </a>
        </div>
      </div>
    </header>

    <form id="eduForm" class="space-y-6">
      <input type="hidden" id="program_id" value="<?php echo $id; ?>">

      <section class="bg-white border border-gray-100 rounded-xl shadow-sm p-6 space-y-6">
        <div class="flex items-center justify-between">
          <h2 class="text-sm font-semibold text-gray-800 uppercase tracking-wider">기본 정보</h2>
          <span class="text-xs text-gray-400">필수 항목을 확인해 주세요</span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
          <div class="space-y-2">
            <label class="text-sm font-medium text-gray-700">제목<span class="text-red-500">*</span></label>
            <input type="text" id="title" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" required>
          </div>
          <div class="space-y-2">
            <label class="text-sm font-medium text-gray-700">대상</label>
            <input type="text" id="target" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="예) 유아, 초등학생, 단체 등">
          </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
          <div class="space-y-2">
            <label class="text-sm font-medium text-gray-700">접수 기간</label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div class="space-y-1">
                <span class="text-xs text-gray-500 uppercase">시작</span>
                <input type="datetime-local" id="apply_start" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
              </div>
              <div class="space-y-1">
                <span class="text-xs text-gray-500 uppercase">종료</span>
                <input type="datetime-local" id="apply_end" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
              </div>
            </div>
          </div>
          <div class="space-y-2">
            <label class="text-sm font-medium text-gray-700">운영 기간</label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div class="space-y-1">
                <span class="text-xs text-gray-500 uppercase">시작</span>
                <input type="datetime-local" id="run_start" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
              </div>
              <div class="space-y-1">
                <span class="text-xs text-gray-500 uppercase">종료</span>
                <input type="datetime-local" id="run_end" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
              </div>
            </div>
          </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
          <div class="space-y-2">
            <label class="text-sm font-medium text-gray-700">장소</label>
            <input type="text" id="place" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="예) 생태학습관 2층">
          </div>
          <div class="space-y-2">
            <label class="text-sm font-medium text-gray-700">이용료</label>
            <input type="text" id="fee" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="예) 무료 / 1인 5,000원">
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
            <input type="number" id="capacity" min="0" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="숫자만 입력">
          </div>
          <div class="space-y-2">
            <label class="text-sm font-medium text-gray-700">접수 방법</label>
            <select id="apply_method" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
              <option value="">선택하세요</option>
              <option value="homepage_firstcome">홈페이지 신청 (선착순)</option>
              <option value="homepage_lottery">홈페이지 신청 (추첨)</option>
            </select>
          </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
          <div class="space-y-2">
            <label class="text-sm font-medium text-gray-700">취소 가능 기간</label>
            <input type="datetime-local" id="cancel_until" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100">
          </div>
          <div class="space-y-2">
            <label class="text-sm font-medium text-gray-700">문의 전화</label>
            <input type="text" id="contact_phone" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="예) 055-000-0000">
          </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
          <div class="space-y-2">
            <label class="text-sm font-medium text-gray-700">선별 방법</label>
            <input type="text" id="selection_method" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="예) 선착순, 추첨, 심사 등">
          </div>
          <div class="space-y-2">
            <label class="text-sm font-medium text-gray-700">준비물</label>
            <input type="text" id="materials" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100" placeholder="예) 필기도구, 편한 복장 등">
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
          <textarea id="summary" rows="3" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder-gray-400 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100 resize-none" placeholder="두세 문장으로 핵심 내용을 요약해 주세요."></textarea>
        </div>
        <div class="space-y-2">
          <label class="text-sm font-medium text-gray-700">상세 소개</label>
          <textarea id="description" class="block w-full rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm focus:border-indigo-500 focus:ring-2 focus:ring-indigo-100"></textarea>
          <p class="text-xs text-gray-400">이미지 첨부는 에디터의 업로드 기능을 사용해 주세요.</p>
        </div>
      </section>

      <section id="rounds" class="bg-white border border-gray-100 rounded-xl shadow-sm p-6 space-y-6">
        <div class="flex items-center justify-between">
          <h2 class="text-sm font-semibold text-gray-800 uppercase tracking-wider">회차 관리</h2>
          <span class="text-xs text-gray-400">하루 여러 회차의 시간과 정원을 관리하세요</span>
        </div>
        <div class="space-y-3">
          <div class="flex flex-wrap gap-2 items-end">
            <!-- 날짜 입력 제거: 운영 기간 내 회차는 시간 단위로만 관리 -->
            <div>
              <label class="block text-xs text-gray-500">시작 시각</label>
              <select id="round_start_h" class="border rounded px-2 py-1 text-sm">
                <option value="">선택</option>
                <option value="06">06</option>
                <option value="07">07</option>
                <option value="08">08</option>
                <option value="09">09</option>
                <option value="10">10</option>
                <option value="11">11</option>
                <option value="12">12</option>
                <option value="13">13</option>
                <option value="14">14</option>
                <option value="15">15</option>
                <option value="16">16</option>
                <option value="17">17</option>
                <option value="18">18</option>
                <option value="19">19</option>
                <option value="20">20</option>
              </select>
            </div>
            <div>
              <label class="block text-xs text-gray-500">종료 시각</label>
              <select id="round_end_h" class="border rounded px-2 py-1 text-sm">
                <option value="">선택</option>
                <option value="06">06</option>
                <option value="07">07</option>
                <option value="08">08</option>
                <option value="09">09</option>
                <option value="10">10</option>
                <option value="11">11</option>
                <option value="12">12</option>
                <option value="13">13</option>
                <option value="14">14</option>
                <option value="15">15</option>
                <option value="16">16</option>
                <option value="17">17</option>
                <option value="18">18</option>
                <option value="19">19</option>
                <option value="20">20</option>
              </select>
            </div>
            <div>
              <label class="block text-xs text-gray-500">정원</label>
              <input type="number" id="round_capacity" class="border rounded px-2 py-1 text-sm w-28" min="0" placeholder="예) 30">
            </div>
            
            <div>
              <label class="block text-xs text-gray-500">상태</label>
              <select id="round_status" class="border rounded px-2 py-1 text-sm">
                <option value="open">open</option>
                <option value="closed">closed</option>
                <option value="cancelled">cancelled</option>
              </select>
            </div>
            <div class="flex-1 min-w-[220px]">
              <label class="block text-xs text-gray-500">비고</label>
              <input type="text" id="round_notes" class="border rounded px-2 py-1 text-sm w-full" placeholder="메모">
            </div>
            <input type="hidden" id="round_id" value="">
            <button type="button" id="btnRoundSave" class="px-3 py-2 bg-indigo-600 text-white rounded text-sm">회차 저장</button>
            <button type="button" id="btnRoundReset" class="px-3 py-2 border border-gray-300 rounded text-sm">초기화</button>
          </div>
          <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
              <thead class="bg-gray-50">
                <tr>
                  <th class="px-2 py-2 text-left">ID</th>
                  <th class="px-2 py-2 text-left">시간</th>
                  <th class="px-2 py-2 text-left">정원</th>
                  <th class="px-2 py-2 text-left">상태</th>
                  <th class="px-2 py-2 text-left">비고</th>
                  <th class="px-2 py-2 text-left">관리</th>
                </tr>
              </thead>
              <tbody id="roundRows">
                <tr><td colspan="6" class="px-3 py-4 text-center text-gray-500">회차를 불러오는 중...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>

      <section class="bg-white border border-gray-100 rounded-xl shadow-sm p-6 space-y-6">
        <div class="flex items-center justify-between">
          <h2 class="text-sm font-semibold text-gray-800 uppercase tracking-wider">이미지 관리</h2>
          <span class="text-xs text-gray-400">대표 이미지와 썸네일을 업데이트하세요</span>
        </div>
        <div class="flex flex-col lg:flex-row lg:items-center gap-3">
          <input type="file" id="imageInput" accept="image/*" class="hidden">
          <button type="button" id="btnPickImage" class="inline-flex items-center gap-2 px-4 py-2 border border-gray-200 rounded-lg text-sm text-gray-700 hover:bg-gray-50">
            <i class="far fa-image"></i>
            이미지 변경
          </button>
          <button type="button" id="btnCropThumb" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm disabled:opacity-50" disabled>
            <i class="fas fa-crop"></i>
            썸네일 재생성
          </button>
          <p class="text-xs text-gray-400">권장 크기 1200px 이상 · 필요 시 새로 업로드 후 썸네일을 다시 생성하세요.</p>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div class="p-4 border border-gray-100 rounded-xl">
            <p class="text-xs font-semibold text-gray-500 uppercase">대표 이미지</p>
            <div id="imagePreview" class="mt-2 aspect-video bg-gray-50 rounded-lg flex items-center justify-center text-sm text-gray-400">이미지가 없습니다</div>
          </div>
          <div class="p-4 border border-gray-100 rounded-xl">
            <p class="text-xs font-semibold text-gray-500 uppercase">썸네일</p>
            <div id="thumbPreview" class="mt-2 aspect-square bg-gray-50 rounded-lg flex items-center justify-center text-sm text-gray-400">썸네일이 없습니다</div>
          </div>
        </div>
        <input type="hidden" id="image_url">
        <input type="hidden" id="thumbnail_url">
      </section>

      <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 pt-2">
        <p class="text-xs text-gray-400">변경 사항 저장 후 목록에서 업데이트된 내용을 확인할 수 있습니다.</p>
        <div class="flex gap-2">
          <a href="?page=edu/manage" class="inline-flex items-center gap-2 px-4 py-2 border border-gray-200 rounded-lg text-sm text-gray-600 hover:border-gray-300">취소</a>
          <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm hover:bg-indigo-700">
            <i class="fas fa-save"></i>
            저장하기
          </button>
        </div>
      </div>
    </form>
  </div>
</div>

<div id="cropModal" class="fixed inset-0 bg-black bg-opacity-60 hidden z-50 items-center justify-center">
  <div class="bg-white rounded-lg shadow-lg max-w-4xl w-full mx-4">
    <div class="flex items-center justify-between px-4 py-3 border-b">
      <h3 class="text-lg font-semibold">썸네일 자르기</h3>
      <button type="button" id="cropClose" class="text-gray-500 hover:text-gray-700 text-2xl">&times;</button>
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
  cropper: null,
  ratio: '1:1',
  imageUrl: '',
  imagePath: '',
  thumbUrl: ''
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
        for(let i=0;i<files.length;i++) uploadEditorImage(files[i]);
      }
    }
  });

  document.getElementById('btnPickImage').addEventListener('click', ()=>document.getElementById('imageInput').click());
  document.getElementById('imageInput').addEventListener('change', onImageSelected);
  document.getElementById('btnCropThumb').addEventListener('click', openCropModal);
  document.getElementById('cropClose').addEventListener('click', closeCropModal);
  document.getElementById('cropCancel').addEventListener('click', closeCropModal);
  document.getElementById('cropApply').addEventListener('click', applyCrop);
  document.querySelectorAll('.ratio-btn').forEach(btn=>btn.addEventListener('click', changeRatio));
  document.getElementById('eduForm').addEventListener('submit', submitForm);

  loadProgram();
  loadRoundsUI();
});

function loadProgram(){
  const id = document.getElementById('program_id').value;
  fetch('/admin/api/edu/get.php?id='+id)
    .then(r=>r.json())
    .then(res=>{
      if(!(res && res.success && res.item)){ alert(res.error || '데이터를 불러오지 못했습니다.'); location.href='?page=edu/manage'; return; }
      const item = res.item;
      fillForm(item);
    }).catch(()=>{ alert('데이터 로딩 중 오류가 발생했습니다.'); location.href='?page=edu/manage'; });
}

function fillForm(item){
  const setVal = (id,val)=>{ const el=document.getElementById(id); if(!el) return; if(el.type === 'datetime-local'){ el.value = toDatetimeLocal(val); } else { el.value = val ?? ''; } };
  setVal('title', item.title || '');
  setVal('target', item.target || '');
  setVal('apply_start', item.apply_start || '');
  setVal('apply_end', item.apply_end || '');
  setVal('place', item.place || '');
  setVal('fee', item.fee || '');
  setVal('capacity', item.capacity || '');
  setVal('apply_method', item.apply_method || '');
  setVal('run_start', item.run_start || '');
  setVal('run_end', item.run_end || '');
  setVal('cancel_until', item.cancel_until || '');
  setVal('contact_phone', item.contact_phone || '');
  setVal('selection_method', item.selection_method || '');
  setVal('materials', item.materials || '');
  setVal('summary', item.summary || '');
  $('#description').summernote('code', item.description || '');
  state.imageUrl = item.image_url || '';
  state.imagePath = item.image_url || '';
  state.thumbUrl = item.thumbnail_url || '';
  document.getElementById('image_url').value = state.imageUrl;
  document.getElementById('thumbnail_url').value = state.thumbUrl;
  document.getElementById('btnCropThumb').disabled = !state.imageUrl;
  document.getElementById('imagePreview').innerHTML = state.imageUrl ? `<img src="${state.imageUrl}" class="w-full h-full object-cover rounded">` : '이미지가 없습니다';
  document.getElementById('thumbPreview').innerHTML = state.thumbUrl ? `<img src="${state.thumbUrl}" class="w-full h-full object-cover rounded">` : '썸네일이 없습니다';
}

function toDatetimeLocal(val){
  if(!val) return '';
  return val.replace(' ', 'T').slice(0,16);
}

// 회차 관리 UI 스크립트
function loadRoundsUI(){
  const pid = document.getElementById('program_id').value;
  fetch('/admin/api/edu/rounds_list.php?program_id='+encodeURIComponent(pid))
    .then(r=>r.json()).then(res=>{
      const tb = document.getElementById('roundRows');
      if(!tb) return;
      if(!(res&&res.success)) { tb.innerHTML = `<tr><td colspan="6" class="px-3 py-4 text-center text-red-500">회차 목록 로드 실패</td></tr>`; return; }
      const items = res.items||[];
      if(!items.length){ tb.innerHTML = `<tr><td colspan="6" class="px-3 py-4 text-center text-gray-500">등록된 회차가 없습니다.</td></tr>`; return; }
      tb.innerHTML = items.map(it=>{
        const fmt = (t)=> t ? (String(t).split(':')[0] + ':00') : '';
        const time = [fmt(it.round_start), fmt(it.round_end)].filter(Boolean).join(' ~ ');
        return `<tr class="border-b">
          <td class="px-2 py-2">${it.id}</td>
          <td class="px-2 py-2">${time}</td>
          <td class="px-2 py-2">${it.capacity??''}</td>
          <td class="px-2 py-2">${it.status||''}</td>
          <td class="px-2 py-2">${escapeHtml(it.notes||'')}</td>
          <td class="px-2 py-2 flex gap-1">
            <button class="px-2 py-1 text-xs border rounded btnRoundEdit" data-id="${it.id}">수정</button>
            <button class="px-2 py-1 text-xs bg-red-600 text-white rounded btnRoundDel" data-id="${it.id}">삭제</button>
          </td>
        </tr>`;
      }).join('');
      document.querySelectorAll('.btnRoundEdit').forEach(b=>b.addEventListener('click', ()=>editRound(b.getAttribute('data-id'))));
      document.querySelectorAll('.btnRoundDel').forEach(b=>b.addEventListener('click', ()=>deleteRound(b.getAttribute('data-id'))));
    }).catch(()=>{
      const tb = document.getElementById('roundRows');
      if(tb) tb.innerHTML = `<tr><td colspan="6" class="px-3 py-4 text-center text-red-500">회차 목록 로드 실패</td></tr>`;
    });

  const btnSave = document.getElementById('btnRoundSave');
  if (btnSave) btnSave.addEventListener('click', saveRound);
  const btnReset = document.getElementById('btnRoundReset');
  if (btnReset) btnReset.addEventListener('click', resetRoundForm);
}

function resetRoundForm(){
  ['round_id','round_start_h','round_end_h','round_capacity','round_notes'].forEach(id=>{ const el=document.getElementById(id); if(!el) return; el.value=''; });
  const st = document.getElementById('round_status'); if(st) st.value='open';
}

function saveRound(){
  const pid = parseInt(document.getElementById('program_id').value,10);
  const sh = document.getElementById('round_start_h').value;
  const eh = document.getElementById('round_end_h').value;
  const payload = {
    id: document.getElementById('round_id').value ? parseInt(document.getElementById('round_id').value,10) : undefined,
    program_id: pid,
    round_start: sh ? `${sh}:00` : null,
    round_end: eh ? `${eh}:00` : null,
    capacity: document.getElementById('round_capacity').value ? parseInt(document.getElementById('round_capacity').value,10) : null,
    status: document.getElementById('round_status').value || 'open',
    notes: document.getElementById('round_notes').value || null
  };
  // 시간 유효성 검사: 정시(분은 00)이며 시작<종료
  if(!sh || !eh){ alert('시작/종료 시간을 선택하세요.'); return; }
  const s = parseInt(sh,10), e = parseInt(eh,10);
  if(Number.isNaN(s)||Number.isNaN(e)){ alert('시간 선택이 올바르지 않습니다.'); return; }
  if(s >= e){ alert('종료 시간은 시작 시간보다 늦어야 합니다.'); return; }
  fetch('/admin/api/edu/rounds_upsert.php',{
    method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload)
  }).then(r=>r.json()).then(res=>{
    if(res&&res.success){ alert('저장되었습니다.'); resetRoundForm(); loadRoundsUI(); }
    else { alert(res.error||'저장 실패'); }
  }).catch(()=>alert('서버 오류가 발생했습니다.'));
}

function editRound(id){
  const pid = document.getElementById('program_id').value;
  fetch('/admin/api/edu/rounds_list.php?program_id='+encodeURIComponent(pid))
    .then(r=>r.json()).then(res=>{
      if(!(res&&res.success)) return;
      const it = (res.items||[]).find(x=>String(x.id)===String(id));
      if(!it) return;
      document.getElementById('round_id').value = it.id;
      const sh = (it.round_start||'').split(':')[0] || '';
      const eh = (it.round_end||'').split(':')[0] || '';
      document.getElementById('round_start_h').value = sh;
      document.getElementById('round_end_h').value = eh;
      document.getElementById('round_capacity').value = it.capacity ?? '';
      document.getElementById('round_status').value = it.status || 'open';
      document.getElementById('round_notes').value = it.notes || '';
      document.getElementById('round_start_h').focus();
    });
}

function deleteRound(id){
  if(!confirm('삭제하시겠습니까?')) return;
  const fd=new FormData(); fd.append('id', id); fd.append('program_id', document.getElementById('program_id').value);
  fetch('/admin/api/edu/rounds_delete.php',{method:'POST', body: fd})
    .then(r=>r.json()).then(res=>{ if(res&&res.success){ loadRoundsUI(); } else { alert(res.error||'삭제 실패'); } })
    .catch(()=>alert('서버 오류가 발생했습니다.'));
}

function escapeHtml(str){ if(str==null) return ''; return String(str).replace(/[&<>"]+/g, s=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;' }[s])); }

function uploadEditorImage(file){
  const fd = new FormData(); fd.append('file', file);
  fetch('/admin/api/board/upload.php',{method:'POST',body:fd})
    .then(r=>r.json()).then(res=>{
      if(res && res.success){ $('#description').summernote('insertImage', res.file.url); }
      else { alert(res.error || '이미지 업로드 실패'); }
    }).catch(()=>alert('이미지 업로드 중 오류가 발생했습니다.'));
}

function onImageSelected(e){
  const file = e.target.files[0];
  if(!file) return;
  if(!file.type.startsWith('image/')){ alert('이미지 파일만 업로드할 수 있습니다.'); return; }
  const fd = new FormData(); fd.append('file', file);
  fetch('/admin/api/board/upload.php',{method:'POST',body:fd})
    .then(r=>r.json()).then(res=>{
      if(!(res && res.success)){ alert(res.error || '업로드 실패'); return; }
      state.imageUrl = res.file.url;
      state.imagePath = res.file.url;
      document.getElementById('image_url').value = state.imageUrl;
      document.getElementById('imagePreview').innerHTML = `<img src="${state.imageUrl}" class="w-full h-full object-cover rounded">`;
      document.getElementById('btnCropThumb').disabled = false;
      state.thumbUrl = '';
      document.getElementById('thumbPreview').innerHTML = '썸네일을 생성하세요';
      document.getElementById('thumbnail_url').value = '';
    }).catch(()=>alert('이미지 업로드 중 오류가 발생했습니다.'));
}

function openCropModal(){
  if(!state.imageUrl){ alert('먼저 이미지를 업로드하세요.'); return; }
  const modal=document.getElementById('cropModal');
  modal.classList.remove('hidden'); modal.classList.add('flex');
  const img=document.getElementById('cropImage');
  img.src = state.imageUrl + '?_=' + Date.now();
  if(state.cropper){ state.cropper.destroy(); }
  state.cropper = new Cropper(img,{ aspectRatio: ratioToNumber(state.ratio), viewMode:1 });
}

function closeCropModal(){
  const modal=document.getElementById('cropModal');
  modal.classList.add('hidden'); modal.classList.remove('flex');
  if(state.cropper){ state.cropper.destroy(); state.cropper=null; }
}

function changeRatio(e){
  const btn=e.currentTarget; const ratio=btn.dataset.ratio;
  state.ratio=ratio;
  document.querySelectorAll('.ratio-btn').forEach(b=>{
    if(b===btn){ b.classList.add('bg-indigo-500','text-white','border-indigo-500'); b.classList.remove('text-gray-700','border-gray-300'); }
    else { b.classList.remove('bg-indigo-500','text-white','border-indigo-500'); b.classList.add('text-gray-700','border-gray-300'); }
  });
  if(state.cropper){ state.cropper.setAspectRatio(ratioToNumber(ratio)); }
}

function ratioToNumber(r){ if(r==='4:3') return 4/3; if(r==='16:9') return 16/9; return 1; }

function applyCrop(){
  if(!state.cropper){ alert('크롭 정보가 없습니다.'); return; }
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
      ratio: state.ratio
    })
  }).then(r=>r.json()).then(res=>{
    if(!(res && res.success)){ alert(res.message || '썸네일 생성 실패'); return; }
    state.thumbUrl = res.thumb_url;
    document.getElementById('thumbnail_url').value = state.thumbUrl;
    document.getElementById('thumbPreview').innerHTML = `<img src="${state.thumbUrl}" class="w-full h-full object-cover rounded">`;
    closeCropModal();
  }).catch(()=>alert('썸네일 생성 중 오류가 발생했습니다.'));
}

function submitForm(e){
  e.preventDefault();
  const payload = buildPayload();
  if(!payload.title){ alert('제목을 입력하세요.'); return; }
  if(!payload.image_url){ if(!confirm('대표 이미지 없이 저장하시겠습니까?')) return; }
  if(payload.image_url && !payload.thumbnail_url){ if(!confirm('썸네일이 없습니다. 그대로 저장하시겠습니까?')) return; }
  fetch('/admin/api/edu/update.php',{
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify(payload)
  }).then(r=>r.json()).then(res=>{
    if(res && res.success){ alert('수정되었습니다.'); location.href='?page=edu/manage'; }
    else { alert(res.error || '수정 중 오류가 발생했습니다.'); }
  }).catch(()=>alert('서버 오류가 발생했습니다.'));
}

function buildPayload(){
  const id = document.getElementById('program_id').value;
  const getVal = id=>document.getElementById(id).value;
  const toDT = id=>{ const v=getVal(id); if(!v) return null; return (v.length>16 ? v.replace('T',' ') : v.replace('T',' ')+':00'); };
  return {
    id: parseInt(id,10),
    title: getVal('title').trim(),
    target: getVal('target').trim() || null,
    apply_start: toDT('apply_start'),
    apply_end: toDT('apply_end'),
    place: getVal('place').trim() || null,
    fee: getVal('fee').trim() || null,
    capacity: getVal('capacity') ? parseInt(getVal('capacity'),10) : null,
    run_start: toDT('run_start'),
    run_end: toDT('run_end'),
    apply_method: getVal('apply_method') || null,
    cancel_until: toDT('cancel_until'),
    contact_phone: getVal('contact_phone').trim() || null,
    selection_method: getVal('selection_method').trim() || null,
    summary: getVal('summary').trim() || null,
    materials: getVal('materials').trim() || null,
    description: $('#description').summernote('code'),
    image_url: getVal('image_url'),
    thumbnail_url: getVal('thumbnail_url')
  };
}
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
