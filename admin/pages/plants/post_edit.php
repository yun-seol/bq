<?php
$pageTitle = '식물 수정';
$pageSubtitle = '식물도감 수정 (사진 최대 10장, 태그)';
require_once __DIR__ . '/../../config/config.php';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { header('Location: ?page=plants/manage'); exit; }
include __DIR__ . '/../../includes/header.php';
?>
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css" rel="stylesheet">
<div class="bg-white shadow rounded-lg p-6 max-w-5xl">
  <div class="flex justify-between items-center mb-6">
    <div>
      <h2 class="text-2xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
      <p class="text-sm text-gray-500">필드 및 사진/태그를 수정할 수 있습니다.</p>
    </div>
    <div class="flex gap-2">
      <a href="?page=plants/view&id=<?php echo $id; ?>" class="px-3 py-2 border border-gray-300 rounded text-sm">상세</a>
      <a href="?page=plants/manage" class="px-3 py-2 border border-gray-300 rounded text-sm">목록</a>
    </div>
  </div>

  <form id="plantForm" class="space-y-6">
    <input type="hidden" id="plant_id" value="<?php echo $id; ?>">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <div>
        <label class="block text-sm font-medium text-gray-700">식물명(국문)<span class="text-red-500">*</span></label>
        <input type="text" id="korean_name" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required>
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">영문명</label>
        <input type="text" id="english_name" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
      </div>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <div>
        <label class="block text-sm font-medium text-gray-700">학명</label>
        <input type="text" id="scientific_name" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">용도</label>
        <input type="text" id="usage" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
      </div>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <div>
        <label class="block text-sm font-medium text-gray-700">꽃말</label>
        <input type="text" id="flower_language" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">원산지</label>
        <input type="text" id="origin" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
      </div>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <div>
        <label class="block text-sm font-medium text-gray-700">분포면적</label>
        <input type="text" id="distribution_area" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
      </div>
      <div>
        <label class="block text-sm font-medium text-gray-700">썸네일 URL</label>
        <input type="text" id="thumb_url" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
      </div>
    </div>

    <div>
      <label class="block text-sm font-medium text-gray-700">대표 이미지 및 썸네일</label>
      <div class="mt-2 flex flex-col sm:flex-row sm:items-center gap-3">
        <input type="file" id="imageInput" accept="image/*" class="hidden">
        <button type="button" id="btnPickImage" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 rounded text-sm">이미지 선택</button>
        <button type="button" id="btnCropThumb" class="px-4 py-2 bg-indigo-600 text-white rounded text-sm disabled:opacity-50" disabled>썸네일 생성</button>
      </div>
      <p class="mt-1 text-xs text-gray-500">권장 크기 1200px 이상. 선택 후 자르기 도구로 정사각/4:3/16:9 썸네일을 생성하세요.</p>
      <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
          <p class="text-sm font-medium text-gray-700 mb-2">대표 이미지 미리보기</p>
          <div id="imagePreview" class="border rounded bg-gray-50 aspect-video flex items-center justify-center text-sm text-gray-400">이미지를 선택하세요</div>
        </div>
        <div>
          <p class="text-sm font-medium text-gray-700 mb-2">썸네일 미리보기</p>
          <div id="thumbPreview" class="border rounded bg-gray-50 aspect-square flex items-center justify-center text-sm text-gray-400">썸네일을 생성하세요</div>
        </div>
      </div>
    </div>

    <div>
      <label class="block text-sm font-medium text-gray-700">식물특징</label>
      <textarea id="feature" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></textarea>
    </div>
    <div>
      <label class="block text-sm font-medium text-gray-700">문화/예술에서 언급</label>
      <textarea id="culture_note" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></textarea>
    </div>
    <div>
      <label class="block text-sm font-medium text-gray-700">주변에서 볼 수 있는 장소(텍스트)</label>
      <textarea id="places_note" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></textarea>
    </div>
    <div>
      <label class="block text-sm font-medium text-gray-700">지도 데이터(GeoJSON)</label>
      <textarea id="places_geojson" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm"></textarea>
    </div>

    <div>
      <label class="block text-sm font-medium text-gray-700">태그(# 해시태그)</label>
      <input type="text" id="tags" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" placeholder="#다년생, #관엽 ...">
    </div>

    <div>
      <label class="block text-sm font-medium text-gray-700">사진(최대 10장)</label>
      <div class="mt-2 flex items-center gap-2">
        <input id="photoInput" type="file" accept="image/*" multiple class="hidden">
        <button type="button" id="btnPickPhoto" class="px-3 py-2 bg-gray-100 rounded">사진 추가</button>
      </div>
      <div id="photos" class="mt-3 grid grid-cols-2 md:grid-cols-5 gap-3"></div>
    </div>

    <div class="flex justify-end gap-2 pt-4">
      <a href="?page=plants/manage" class="px-4 py-2 border border-gray-300 rounded text-sm text-gray-700">취소</a>
      <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded text-sm">저장</button>
    </div>
  </form>
</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/lang/summernote-ko-KR.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js"></script>
<script>
const MAX_PHOTOS = 10;
const state = { photos: [], tags: [], imageUrl:'', cropper:null, cropRatio:'1:1' };
$(function(){
  $('#feature,#culture_note,#places_note').summernote({ height: 220, lang:'ko-KR' });
  $('#btnPickPhoto').on('click', ()=>$('#photoInput').click());
  $('#photoInput').on('change', onPhotosSelected);
  $('#plantForm').on('submit', submitForm);
  loadPlant();
  document.getElementById('btnPickImage').addEventListener('click', ()=> document.getElementById('imageInput').click());
  document.getElementById('imageInput').addEventListener('change', onImageSelected);
  document.getElementById('btnCropThumb').addEventListener('click', openCropModal);
});

function loadPlant(){
  const id = document.getElementById('plant_id').value;
  fetch('/admin/api/plants/get.php?id='+id).then(r=>r.json()).then(res=>{
    if(!(res&&res.success&&res.item)){ alert(res.error||'데이터 없음'); location.href='?page=plants/manage'; return; }
    const it = res.item;
    setVal('korean_name', it.korean_name||'');
    setVal('english_name', it.english_name||'');
    setVal('scientific_name', it.scientific_name||'');
    setVal('usage', it.usage||'');
    setVal('flower_language', it.flower_language||'');
    setVal('origin', it.origin||'');
    setVal('distribution_area', it.distribution_area||'');
    setVal('thumb_url', it.thumb_url||'');
    $('#feature').summernote('code', it.feature||'');
    $('#culture_note').summernote('code', it.culture_note||'');
    $('#places_note').summernote('code', it.places_note||'');
    setVal('places_geojson', it.places_geojson||'');
    state.photos = (res.photos||[]).map((p,i)=>({ file_url:p.file_url, original_name:p.original_name||null, sort_order: p.sort_order ?? i }));
    renderPhotos();
    const tags = (res.tags||[]).join(', ');
    setVal('tags', tags);
  }).catch(()=>{ alert('로딩 오류'); location.href='?page=plants/manage'; });
}
function setVal(id,v){ const el=document.getElementById(id); if(!el) return; el.value=v; }

function onPhotosSelected(e){
  const files = Array.from(e.target.files||[]);
  for (const f of files){ if (state.photos.length >= MAX_PHOTOS) { alert('최대 10장'); break; } addPhoto(f); }
  e.target.value = '';
}

function addPhoto(file){
  if(!file.type.startsWith('image/')){ alert('이미지 파일만 가능'); return; }
  const fd = new FormData(); fd.append('file', file);
  fetch('/admin/api/board/upload.php',{method:'POST',body:fd}).then(r=>r.json()).then(res=>{
    if(!(res&&res.success)){ alert(res.error||'업로드 실패'); return; }
    state.photos.push({ file_url: res.file.url, original_name: file.name, sort_order: state.photos.length });
    renderPhotos();
  }).catch(()=>alert('업로드 중 오류'));
}

function renderPhotos(){
  const box = document.getElementById('photos');
  if(!state.photos.length){ box.innerHTML = '<div class="col-span-5 text-center text-gray-400 text-sm border rounded p-6">사진이 없습니다</div>'; return; }
  box.innerHTML = state.photos.map((p,i)=>`
    <div class="border rounded overflow-hidden relative group">
      <img src="${p.file_url}" class="w-full h-32 object-cover" alt="photo">
      <div class="absolute inset-0 bg-black/40 hidden group-hover:flex items-center justify-center gap-2">
        <button class="text-white text-xs px-2 py-1 border rounded" onclick="movePhoto(${i},-1)">앞으로</button>
        <button class="text-white text-xs px-2 py-1 border rounded" onclick="movePhoto(${i},1)">뒤로</button>
        <button class="text-white text-xs px-2 py-1 border rounded" onclick="removePhoto(${i})">삭제</button>
      </div>
    </div>`).join('');
}
function movePhoto(idx,dir){ const j=idx+dir; if(j<0||j>=state.photos.length) return; const t=state.photos[idx]; state.photos[idx]=state.photos[j]; state.photos[j]=t; state.photos.forEach((p,k)=>p.sort_order=k); renderPhotos(); }
function removePhoto(idx){ state.photos.splice(idx,1); state.photos.forEach((p,k)=>p.sort_order=k); renderPhotos(); }

function submitForm(e){
  e.preventDefault();
  const payload = collectPayload();
  if(!payload.korean_name){ alert('식물명을 입력하세요'); return; }
  if(state.photos.length>MAX_PHOTOS){ alert('사진은 최대 10장'); return; }
  payload.id = parseInt(document.getElementById('plant_id').value,10);
  payload.photos = state.photos.slice(0,MAX_PHOTOS);
  payload.tags = parseTags(document.getElementById('tags').value);
  fetch('/admin/api/plants/update.php',{ method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload) })
    .then(r=>r.json()).then(res=>{
      if(res&&res.success){ alert('수정되었습니다.'); location.href='?page=plants/manage'; }
      else { alert(res.error||'수정 실패'); }
    }).catch(()=>alert('서버 오류'));
}

function collectPayload(){
  const g = id=>document.getElementById(id).value;
  return {
    korean_name: g('korean_name').trim(),
    english_name: g('english_name').trim()||null,
    scientific_name: g('scientific_name').trim()||null,
    usage: g('usage').trim()||null,
    flower_language: g('flower_language').trim()||null,
    origin: g('origin').trim()||null,
    distribution_area: g('distribution_area').trim()||null,
    feature: $('#feature').summernote('code'),
    culture_note: $('#culture_note').summernote('code'),
    places_note: $('#places_note').summernote('code'),
    places_geojson: g('places_geojson').trim()||null,
    thumb_url: g('thumb_url').trim()||null
  };
}

function parseTags(input){
  return input.split(',').map(s=>s.trim()).filter(s=>s.length>0).map(s=>s.replace(/^#+/,'')).filter((v,i,a)=>a.indexOf(v)===i);
}

// 대표 이미지 업로드 → 썸네일 크롭 준비
function onImageSelected(e){
  const file = e.target.files && e.target.files[0];
  if(!file) return;
  if(!file.type || !file.type.startsWith('image/')){ alert('이미지 파일만 업로드할 수 있습니다.'); return; }
  const fd = new FormData();
  fd.append('file', file);
  fetch('/admin/api/board/upload.php',{method:'POST',body:fd})
    .then(r=>r.json())
    .then(res=>{
      if(!(res && res.success && res.file && res.file.url)){
        alert((res && (res.error||res.message)) || '업로드 실패');
        return;
      }
      state.imageUrl = res.file.url;
      const prev = document.getElementById('imagePreview');
      if (prev) prev.innerHTML = `<img src="${state.imageUrl}" alt="대표 이미지" class="w-full h-full object-cover rounded">`;
      const btn = document.getElementById('btnCropThumb');
      if (btn) btn.disabled = false;
      const tp = document.getElementById('thumbPreview');
      if (tp) tp.innerHTML = '썸네일을 생성하세요';
    })
    .catch(()=>alert('이미지 업로드 중 오류가 발생했습니다.'));
}

function openCropModal(){
  if(!state.imageUrl){ alert('먼저 이미지를 업로드하세요.'); return; }
  const wrap = document.createElement('div');
  wrap.id = 'tempCropWrap';
  Object.assign(wrap.style, { position:'fixed', inset:'0', background:'rgba(0,0,0,.6)', zIndex:'9999', display:'flex', alignItems:'center', justifyContent:'center' });
  const box = document.createElement('div');
  Object.assign(box.style, { background:'#fff', padding:'16px', borderRadius:'8px', maxWidth:'90vw', maxHeight:'90vh', overflow:'auto' });
  const img = document.createElement('img');
  img.id = 'tempCropImg'; img.src = state.imageUrl + '?_=' + Date.now(); img.style.maxHeight = '60vh';
  const btns = document.createElement('div'); btns.className = 'mt-3 flex gap-2';
  const mkBtn = (txt, cls, handler)=>{ const b=document.createElement('button'); b.textContent=txt; b.className=cls; b.onclick=handler; return b; };
  const b1 = mkBtn('1:1','px-3 py-1 border rounded', ()=>setRatio('1:1'));
  const b2 = mkBtn('4:3','px-3 py-1 border rounded', ()=>setRatio('4:3'));
  const b3 = mkBtn('16:9','px-3 py-1 border rounded', ()=>setRatio('16:9'));
  const ok = mkBtn('썸네일 생성','px-3 py-1 bg-indigo-600 text-white rounded', applyCrop);
  const cancel = mkBtn('취소','px-3 py-1 border rounded', closeCropInline);
  btns.append(b1,b2,b3,ok,cancel);
  box.append(img, btns); wrap.append(box); document.body.append(wrap);
  if (state.cropper) { try { state.cropper.destroy(); } catch(_){} state.cropper=null; }
  state.cropper = new Cropper(img, { aspectRatio: ratioToNumber(state.cropRatio), viewMode: 1 });
}
function closeCropInline(){ const w=document.getElementById('tempCropWrap'); if(w) w.remove(); if(state.cropper){ try{ state.cropper.destroy(); }catch(_){} state.cropper=null; } }
function setRatio(r){ state.cropRatio=r; if(state.cropper){ try{ state.cropper.setAspectRatio(ratioToNumber(r)); }catch(_){} } }
function ratioToNumber(r){ if(r==='4:3') return 4/3; if(r==='16:9') return 16/9; return 1; }
function applyCrop(){
  if(!state.cropper){ alert('크롭 도구가 초기화되지 않았습니다.'); return; }
  const data = state.cropper.getData(true);
  fetch('/admin/api/board/crop_thumbnail.php',{
    method:'POST', headers:{'Content-Type':'application/json'},
    body: JSON.stringify({ image_url: state.imageUrl, x: Math.round(data.x), y: Math.round(data.y), width: Math.round(data.width), height: Math.round(data.height), ratio: state.cropRatio })
  }).then(r=>r.json()).then(res=>{
    if(!(res && res.success && res.thumb_url)){
      alert((res && (res.message||res.error)) || '썸네일 생성 실패');
      return;
    }
    const thumb = res.thumb_url;
    const input = document.getElementById('thumb_url'); if (input) input.value = thumb;
    const prev = document.getElementById('thumbPreview'); if (prev) prev.innerHTML = `<img src="${thumb}" alt="썸네일" class="w-full h-full object-cover rounded">`;
    closeCropInline();
  }).catch(()=>alert('썸네일 생성 중 오류가 발생했습니다.'));
}
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
