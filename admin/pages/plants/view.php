<?php
$pageTitle = '식물 상세보기';
$pageSubtitle = '식물 정보 열람';

require_once __DIR__ . '/../../config/config.php';
include __DIR__ . '/../../includes/header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
?>

<div class="bg-white shadow rounded-lg p-6">
  <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
    <div>
      <h2 class="text-2xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
      <p class="text-sm text-gray-500">등록된 식물의 상세 정보를 확인합니다.</p>
    </div>
    <div class="flex gap-2">
      <a href="?page=plants/manage" class="px-3 py-2 bg-gray-100 rounded text-sm">목록</a>
      <a id="btnEdit" href="#" class="px-3 py-2 bg-yellow-500 text-white rounded text-sm">수정</a>
    </div>
  </div>

  <div id="errorBox" class="hidden p-4 bg-red-50 text-red-700 rounded mb-4 text-sm"></div>

  <div id="loading" class="py-10 text-center text-gray-500">불러오는 중...</div>

  <div id="content" class="hidden grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
      <div>
        <h3 class="text-xl font-semibold" id="plantTitle">-</h3>
        <p class="text-gray-500 mt-1" id="plantSub">-</p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
          <h4 class="font-semibold mb-2">용도</h4>
          <div id="plantUsage" class="text-sm text-gray-800">-</div>
        </div>
        <div>
          <h4 class="font-semibold mb-2">꽃말</h4>
          <div id="plantFlower" class="text-sm text-gray-800">-</div>
        </div>
        <div>
          <h4 class="font-semibold mb-2">원산지</h4>
          <div id="plantOrigin" class="text-sm text-gray-800">-</div>
        </div>
        <div>
          <h4 class="font-semibold mb-2">분포면적</h4>
          <div id="plantDistribution" class="text-sm text-gray-800">-</div>
        </div>
      </div>

      <div>
        <h4 class="font-semibold mb-2">식물특징</h4>
        <div id="plantFeature" class="prose max-w-none text-sm text-gray-800">-</div>
      </div>

      <div>
        <h4 class="font-semibold mb-2">문화/예술에서 언급</h4>
        <div id="plantCulture" class="prose max-w-none text-sm text-gray-800">-</div>
      </div>

      <div>
        <h4 class="font-semibold mb-2">주변에서 볼 수 있는 장소</h4>
        <div id="plantPlacesNote" class="prose max-w-none text-sm text-gray-800">-</div>
      </div>

      <div>
        <h4 class="font-semibold mb-2">지도 데이터(GeoJSON)</h4>
        <pre id="plantGeo" class="text-xs bg-gray-50 p-3 rounded overflow-auto max-h-56">-</pre>
      </div>

      <div>
        <h4 class="font-semibold mb-2">태그</h4>
        <div id="plantTags" class="flex flex-wrap gap-2 text-sm">-</div>
      </div>
    </div>
    <div class="space-y-4">
      <div>
        <h4 class="font-semibold mb-2">대표 썸네일</h4>
        <div id="plantThumb" class="border rounded bg-gray-50 aspect-square flex items-center justify-center text-sm text-gray-400">-</div>
      </div>
      <div>
        <h4 class="font-semibold mb-2">사진</h4>
        <div id="plantPhotos" class="grid grid-cols-2 gap-2"></div>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  const id = <?php echo $id; ?>;
  const $loading = document.getElementById('loading');
  const $error = document.getElementById('errorBox');
  const $content = document.getElementById('content');
  const $title = document.getElementById('plantTitle');
  const $sub = document.getElementById('plantSub');
  const $usage = document.getElementById('plantUsage');
  const $flower = document.getElementById('plantFlower');
  const $origin = document.getElementById('plantOrigin');
  const $distribution = document.getElementById('plantDistribution');
  const $feature = document.getElementById('plantFeature');
  const $culture = document.getElementById('plantCulture');
  const $placesNote = document.getElementById('plantPlacesNote');
  const $geo = document.getElementById('plantGeo');
  const $tags = document.getElementById('plantTags');
  const $photos = document.getElementById('plantPhotos');
  const $thumb = document.getElementById('plantThumb');
  const $btnEdit = document.getElementById('btnEdit');

  if (!id || id <= 0){
    showError('잘못된 접근입니다. (id 누락)');
    return;
  }

  $btnEdit.href = `?page=plants/post_edit&id=${id}`;

  fetch(`/admin/api/plants/get.php?id=${id}`)
    .then(r=>r.json())
    .then(res=>{
      if(!(res && res.success)){
        showError(res && (res.error || res.message) ? (res.error || res.message) : '데이터를 불러오지 못했습니다.');
        return;
      }
      render(res.item, res.photos || [], res.tags || []);
    })
    .catch(()=> showError('서버 오류가 발생했습니다.'));

  function render(item, photos, tags){
    hideLoading();
    $content.classList.remove('hidden');

    const kor = (item.korean_name || '').trim();
    const sci = (item.scientific_name || '').trim();
    const eng = (item.english_name || '').trim();

    $title.textContent = kor || '(무제)';
    const parts = [];
    if (sci) parts.push(sci);
    if (eng) parts.push(eng);
    $sub.textContent = parts.join(' / ') || '-';

    // 기본 필드 렌더링
    $usage.textContent = item.usage || '-';
    $flower.textContent = item.flower_language || '-';
    $origin.textContent = item.origin || '-';
    $distribution.textContent = item.distribution_area || '-';
    $feature.innerHTML = (item.feature && item.feature.indexOf('<') !== -1) ? item.feature : escapeHtml(item.feature || '-');
    $culture.innerHTML = (item.culture_note && item.culture_note.indexOf('<') !== -1) ? item.culture_note : escapeHtml(item.culture_note || '-');
    $placesNote.innerHTML = (item.places_note && item.places_note.indexOf('<') !== -1) ? item.places_note : escapeHtml(item.places_note || '-');
    $geo.textContent = (item.places_geojson && String(item.places_geojson).trim()) ? String(item.places_geojson) : '-';

    // 썸네일
    const thumbUrl = item.thumb_url && String(item.thumb_url).trim() ? String(item.thumb_url).trim() : '';
    if (thumbUrl) {
      $thumb.innerHTML = `<img src="${escapeAttr(thumbUrl)}" alt="썸네일" class="w-full h-full object-cover rounded">`;
    } else {
      $thumb.textContent = '썸네일이 없습니다';
    }

    // 태그: API(tags) 우선, 없으면 item.tags_json(JSON) 사용
    let tagList = Array.isArray(tags) && tags.length ? tags : [];
    if (!tagList.length && item.tags_json) {
      try { const tj = JSON.parse(item.tags_json); if (Array.isArray(tj)) tagList = tj; } catch(e) {}
    }
    if (tagList.length){
      $tags.innerHTML = tagList.map(t=>`<span class="px-2 py-1 bg-green-100 text-green-700 rounded-full">${escapeHtml(String(t))}</span>`).join('');
    } else { $tags.textContent = '-'; }

    if (photos.length){
      $photos.innerHTML = photos.map(p=>{
        const src = p.file_url || p.file_path || p.url || p.image_url || '';
        return `<a href="${escapeAttr(src)}" target="_blank" class="block"><img src="${escapeAttr(src)}" class="w-full h-28 object-cover rounded" onerror="this.style.display='none'"/></a>`;
      }).join('');
    } else {
      $photos.innerHTML = '<div class="text-sm text-gray-500">등록된 사진이 없습니다.</div>';
    }
  }

  function showError(msg){
    hideLoading();
    $error.textContent = msg || '오류가 발생했습니다.';
    $error.classList.remove('hidden');
  }
  function hideLoading(){ $loading.style.display='none'; }

  function escapeHtml(str){
    if (str == null) return '';
    return String(str).replace(/[&<>"']/g, function(s){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;'}[s]});
  }
  function escapeAttr(str){
    return escapeHtml(str).replace(/"/g,'&quot;');
  }
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
