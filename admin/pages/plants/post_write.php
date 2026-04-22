<?php
$pageTitle = '식물 등록';
$pageSubtitle = '식물도감 신규 등록 (사진 최대 10장, 태그 지원)';
require_once __DIR__ . '/../../config/config.php';
include __DIR__ . '/../../includes/header.php';
?>
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css" rel="stylesheet">
<div class="bg-white shadow rounded-lg p-6 max-w-5xl">
  <div class="flex justify-between items-center mb-6">
    <div>
      <h2 class="text-2xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
      <p class="text-sm text-gray-500">필드 입력 후 사진과 태그를 등록하세요. 사진은 최대 10장까지 가능합니다.</p>
    </div>
    <a href="?page=plants/manage" class="px-3 py-2 border border-gray-300 rounded text-sm text-gray-700">목록</a>
  </div>

  <form id="plantForm" class="space-y-6">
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
        <input type="text" id="thumb_url" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" placeholder="대표 썸네일 1장 URL (크롭 도구로 생성 가능)">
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
      <textarea id="places_geojson" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" placeholder='{"type":"FeatureCollection","features":[]}'></textarea>
      <div class="mt-3">
        <label class="block text-sm font-medium text-gray-700 mb-2">군락지(주소/좌표) 입력</label>
        <div id="colonyList" class="space-y-2"></div>
        <div class="mt-2 flex gap-2">
          <button type="button" id="btnAddColony" class="px-3 py-2 border border-gray-300 rounded text-sm">군락지 추가</button>
          <button type="button" id="btnBuildGeo" class="px-3 py-2 bg-gray-100 rounded text-sm">GeoJSON 생성</button>
        </div>
        <p class="mt-1 text-xs text-gray-500">주소와 위도/경도(예: 35.12345, 128.12345)를 입력하세요. GeoJSON은 저장 시 자동으로 생성됩니다.</p>
      </div>
    </div>

    <div>
      <label class="block text-sm font-medium text-gray-700">태그(최대 20개)</label>
      <div id="tagChips" class="mt-2 flex flex-wrap gap-2"></div>
      <div class="mt-2 flex gap-2">
        <input type="text" id="tagInput" class="flex-1 rounded-md border-gray-300 shadow-sm" placeholder="#해시태그 입력 후 Enter">
        <button type="button" id="btnAddTag" class="px-3 py-2 bg-gray-100 rounded text-sm">추가</button>
      </div>
      <p class="text-xs text-gray-500 mt-1">#은 자동 제거됩니다. Enter 또는 추가 버튼으로 태그를 추가하세요. (최대 20개)</p>
    </div>

    <div id="dropZoneWrap">
      <label class="block text-sm font-medium text-gray-700">사진(최대 10장)</label>
      <div class="mt-2 flex items-center gap-2">
        <input id="photoInput" type="file" accept="image/*" multiple class="hidden">
        <button type="button" id="btnPickPhoto" class="px-3 py-2 bg-gray-100 rounded">사진 선택</button>
      </div>
      <div id="dropZone" class="mt-3 border-2 border-dashed border-gray-300 rounded p-6 text-center text-sm text-gray-500">여기로 이미지를 드래그하여 업로드</div>
      <div id="photos" class="mt-3 grid grid-cols-2 md:grid-cols-5 gap-3"></div>
    </div>

    <div class="flex justify-end gap-2 pt-4">
      <a href="?page=plants/manage" class="px-4 py-2 border border-gray-300 rounded text-sm text-gray-700">취소</a>
      <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded text-sm">등록</button>
    </div>
  </form>
</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/lang/summernote-ko-KR.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js"></script>
<script>
const MAX_PHOTOS = 10;
const MAX_TAGS = 20;
const state = { photos: [], imageUrl:'', cropper:null, cropRatio:'1:1', tags: [] };
$(function(){
  $('#feature,#culture_note,#places_note').summernote({ height: 220, lang:'ko-KR' });
  $('#btnPickPhoto').on('click', ()=>$('#photoInput').click());
  $('#photoInput').on('change', onPhotosSelected);
  $('#plantForm').on('submit', submitForm);
  document.getElementById('btnPickImage').addEventListener('click', ()=> document.getElementById('imageInput').click());
  document.getElementById('imageInput').addEventListener('change', onImageSelected);
  document.getElementById('btnCropThumb').addEventListener('click', openCropModal);
  // 태그 이벤트
  document.getElementById('btnAddTag').addEventListener('click', addTagFromInput);
  document.getElementById('tagInput').addEventListener('keydown', function(e){ if(e.key==='Enter'){ e.preventDefault(); addTagFromInput(); }});
  renderTags();
  // 드래그앤드랍 업로더
  initDnDUploader();
  // 군락지 UI
  initColonies();
  document.getElementById('btnAddColony').addEventListener('click', addColonyRow);
  document.getElementById('btnBuildGeo').addEventListener('click', buildGeoFromUI);
});

function onPhotosSelected(e){
  const files = Array.from(e.target.files||[]);
  for (const f of files){ if (state.photos.length >= MAX_PHOTOS) { alert('최대 10장까지 업로드 가능합니다.'); break; } addPhoto(f); }
  e.target.value = '';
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

// 공통 유틸
function escapeHtml(str){ if (str == null) return ''; return String(str).replace(/[&<>"]/g, s=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;' }[s])); }

// 군락지(주소/좌표) UI
function initColonies(){
  if (!document.getElementById('colonyList')) return;
  addColonyRow();
}
function addColonyRow(){
  const wrap = document.getElementById('colonyList'); if(!wrap) return;
  const row = document.createElement('div');
  row.className = 'grid grid-cols-1 md:grid-cols-5 gap-2 items-center';
  row.innerHTML = `<input type="text" class="col-span-2 rounded-md border-gray-300 shadow-sm px-2 py-2" placeholder="주소" data-role="addr">
    <input type="text" class="rounded-md border-gray-300 shadow-sm px-2 py-2" placeholder="위도(lat)" data-role="lat">
    <input type="text" class="rounded-md border-gray-300 shadow-sm px-2 py-2" placeholder="경도(lng)" data-role="lng">
    <button type="button" class="px-3 py-2 border rounded text-sm" onclick="this.parentElement.remove()">삭제</button>`;
  wrap.appendChild(row);
}
function buildGeoFromUI(returnString=false){
  const wrap = document.getElementById('colonyList'); if(!wrap) return null;
  const rows = Array.from(wrap.children||[]);
  const features = [];
  for (const r of rows){
    const addr = (r.querySelector('[data-role="addr"]').value||'').trim();
    const lat = parseFloat((r.querySelector('[data-role="lat"]').value||'').trim());
    const lng = parseFloat((r.querySelector('[data-role="lng"]').value||'').trim());
    if (!addr && (isNaN(lat) || isNaN(lng))) continue;
    if (isNaN(lat) || isNaN(lng)) continue;
    features.push({ type:'Feature', geometry:{ type:'Point', coordinates:[lng, lat] }, properties:{ address: addr } });
  }
  const fc = { type:'FeatureCollection', features };
  const json = JSON.stringify(fc);
  if (!returnString) { const ta=document.getElementById('places_geojson'); if(ta) ta.value=json; }
  return json;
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
  if(!state.photos.length){ box.innerHTML = '<div class="col-span-5 text-center text-gray-400 text-sm border rounded p-6">사진을 추가하세요</div>'; return; }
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
  payload.photos = state.photos.slice(0,MAX_PHOTOS);
  payload.tags_json = state.tags.slice(0, MAX_TAGS);
  // 군락지 UI를 우선으로 places_geojson 자동 반영
  const autoGeo = buildGeoFromUI(true);
  if (autoGeo) { payload.places_geojson = autoGeo; document.getElementById('places_geojson').value = autoGeo; }
  fetch('/admin/api/plants/create.php',{ method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload) })
    .then(r=>r.json()).then(res=>{
      if(res&&res.success){ alert('등록되었습니다.'); location.href='?page=plants/manage'; }
      else { alert(res.error||'등록 실패'); }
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
    thumb_url: g('thumb_url').trim()||null,
    tags_json: JSON.stringify(state.tags.slice(0, MAX_TAGS))
  };
}

// 태그 chips
function addTagFromInput(){
  const input = document.getElementById('tagInput');
  let v = (input.value||'').trim().replace(/^#+/, '');
  if(!v) return; if (state.tags.length >= MAX_TAGS) { alert('태그는 최대 20개까지 가능합니다.'); return; }
  if (state.tags.map(t=>t.toLowerCase()).includes(v.toLowerCase())) { input.value=''; return; }
  state.tags.push(v); input.value=''; renderTags();
}
function removeTag(idx){ state.tags.splice(idx,1); renderTags(); }
function renderTags(){
  const box = document.getElementById('tagChips');
  if(!box) return;
  if(!state.tags.length){ box.innerHTML = '<span class="text-sm text-gray-400">태그가 없습니다</span>'; return; }
  box.innerHTML = state.tags.map((t,i)=>`<span class="px-2 py-1 bg-green-100 text-green-700 rounded-full text-xs inline-flex items-center gap-2">${escapeHtml(t)} <button type="button" class="text-green-800" onclick="removeTag(${i})">&times;</button></span>`).join(' ');
}

// 드래그앤드랍 업로더
function initDnDUploader(){
  const dz = document.getElementById('dropZone');
  if(!dz) return;
  ;['dragenter','dragover','dragleave','drop'].forEach(ev=>dz.addEventListener(ev, e=>{ e.preventDefault(); e.stopPropagation(); }));
  ;['dragenter','dragover'].forEach(ev=>dz.addEventListener(ev, ()=>dz.classList.add('bg-gray-50')));
  ;['dragleave','drop'].forEach(ev=>dz.addEventListener(ev, ()=>dz.classList.remove('bg-gray-50')));
  dz.addEventListener('drop', (e)=>{
    const files = Array.from(e.dataTransfer.files||[]);
    for (const f of files){ if (state.photos.length >= MAX_PHOTOS) { alert('최대 10장까지 업로드 가능합니다.'); break; } addPhoto(f); }
  });
}
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
