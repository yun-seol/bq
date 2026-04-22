<?php
$pageTitle = '방송 관리';
$pageSubtitle = '새 방송 등록';
include __DIR__ . '/../../includes/header.php';
?>

<div class="bg-white shadow rounded-lg p-6 max-w-4xl">
  <div class="flex justify-between items-start mb-6">
    <div>
      <h2 class="text-xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
      <p class="text-sm text-gray-500 mt-1">안내 문구를 입력하면 자동으로 음성(TTS)으로 변환됩니다.</p>
    </div>
    <a href="?page=message/list" class="text-sm text-gray-600 hover:text-gray-900"><i class="fas fa-list mr-1"></i>목록으로</a>
  </div>

  <form id="createForm" class="space-y-8 divide-y divide-gray-100">
    <section class="space-y-4">
      <div class="flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900">기본 정보</h3>
      </div>
      <div class="space-y-4">
        <div>
          <label for="title" class="block text-sm font-medium text-gray-700">방송 제목<span class="text-red-500">*</span></label>
          <input type="text" name="title" id="title" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" placeholder="예: 폐장 안내 방송" required>
        </div>
        <div>
          <label for="content" class="block text-sm font-medium text-gray-700">방송 문구 (TTS 변환)<span class="text-red-500">*</span></label>
          <textarea name="content" id="content" rows="5" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" placeholder="방송될 내용을 텍스트로 입력하세요. 저장 시 자동으로 음성 파일이 생성됩니다." required></textarea>
        </div>
        <div>
          <label for="voice_model" class="block text-sm font-medium text-gray-700">ElevenLabs 목소리 모델<span class="text-red-500">*</span></label>
          <select name="voice_model" id="voice_model" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" required disabled>
            <option value="">한국어 지원 보이스 목록 불러오는 중...</option>
          </select>
          <p class="text-xs text-gray-500 mt-1">young + korean + female 조건의 성우만 표시됩니다. 선택한 모델 ID는 DB(`voice_model`)에 저장됩니다.</p>
          <div id="voiceMeta" class="hidden mt-3 rounded-md border border-gray-200 bg-gray-50 p-3">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-sm">
              <div>
                <span class="text-gray-500">성별:</span>
                <span id="voiceGender" class="font-medium text-gray-900">-</span>
              </div>
              <div>
                <span class="text-gray-500">연령 톤:</span>
                <span id="voiceAge" class="font-medium text-gray-900">-</span>
              </div>
              <div>
                <span class="text-gray-500">한국어 지원:</span>
                <span id="voiceKoreanSupport" class="font-medium text-green-700">-</span>
              </div>
            </div>
            <div id="voicePreviewWrap" class="hidden mt-3">
              <label for="voicePreviewAudio" class="block text-xs font-medium text-gray-700 mb-1">미리듣기</label>
              <audio id="voicePreviewAudio" controls preload="none" class="w-full max-w-md"></audio>
            </div>
          </div>
          <p id="voiceLoadHint" class="text-xs text-gray-500 mt-1"></p>
          <div class="mt-4 rounded-md border border-gray-200 bg-white p-3">
            <label for="voiceTestText" class="block text-sm font-medium text-gray-700">테스트용 한글 문장</label>
            <textarea id="voiceTestText" rows="2" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">안녕하세요. 기청산식물원 안내 방송입니다. 오늘도 즐거운 관람 되시기 바랍니다.</textarea>
            <div class="mt-2 flex items-center gap-2">
              <button type="button" id="voiceTestPlayBtn" class="px-3 py-2 border border-indigo-600 rounded-md text-sm font-medium text-indigo-700 bg-indigo-50 hover:bg-indigo-100">
                <i class="fas fa-play mr-1"></i>선택 모델로 테스트 읽기
              </button>
              <span class="text-xs text-gray-500">크레딧이 사용됩니다.</span>
            </div>
            <div id="voiceTestAudioWrap" class="hidden mt-3">
              <audio id="voiceTestAudio" controls preload="none" class="w-full max-w-md"></audio>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="space-y-6 pt-6">
      <div class="flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900">방송 일정 설정</h3>
      </div>
      
      <!-- Reservation (One-time) -->
      <div class="border rounded-md p-4 bg-gray-50">
        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center">
                <input type="checkbox" name="is_reserved" id="is_reserved" value="1" class="h-4 w-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                <label for="is_reserved" class="ml-2 block text-sm font-medium text-gray-700">예약 방송 (YYYY-MM-DD HH:MM)</label>
            </div>
        </div>
        <div id="reservationOptions" class="hidden pl-6">
            <label class="block text-sm font-medium text-gray-700 mb-1">플레이 날짜 및 시간</label>
            <input type="datetime-local" name="play_datetime" id="play_datetime" class="block w-full max-w-xs rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
            <p class="text-xs text-gray-500 mt-1">지정된 시간에 1회 방송됩니다.</p>
        </div>
      </div>

      <!-- Repeat (Recurring) -->
      <div class="border rounded-md p-4 bg-gray-50">
        <div class="flex items-center justify-between mb-4">
            <div class="flex items-center">
                <input type="checkbox" name="is_repeat" id="is_repeat" value="1" class="h-4 w-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
                <label for="is_repeat" class="ml-2 block text-sm font-medium text-gray-700">반복 방송 (매주 특정 요일/시간)</label>
            </div>
        </div>
        <div id="repeatOptions" class="hidden pl-6 space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">계절 선택</label>
                <div class="flex items-center space-x-4">
                    <label class="inline-flex items-center"><input type="radio" name="season" value="all" checked class="form-radio text-indigo-600"><span class="ml-2">사계절(전체)</span></label>
                    <label class="inline-flex items-center"><input type="radio" name="season" value="summer" class="form-radio text-indigo-600"><span class="ml-2">하절기(6~8월)</span></label>
                    <label class="inline-flex items-center"><input type="radio" name="season" value="winter" class="form-radio text-indigo-600"><span class="ml-2">동절기(12~2월)</span></label>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">요일 선택</label>
                <div class="flex flex-wrap gap-4">
                    <label class="inline-flex items-center"><input type="checkbox" name="days[]" value="1" class="rounded text-indigo-600" checked><span class="ml-2">월</span></label>
                    <label class="inline-flex items-center"><input type="checkbox" name="days[]" value="2" class="rounded text-indigo-600" checked><span class="ml-2">화</span></label>
                    <label class="inline-flex items-center"><input type="checkbox" name="days[]" value="3" class="rounded text-indigo-600" checked><span class="ml-2">수</span></label>
                    <label class="inline-flex items-center"><input type="checkbox" name="days[]" value="4" class="rounded text-indigo-600" checked><span class="ml-2">목</span></label>
                    <label class="inline-flex items-center"><input type="checkbox" name="days[]" value="5" class="rounded text-indigo-600" checked><span class="ml-2">금</span></label>
                    <label class="inline-flex items-center"><input type="checkbox" name="days[]" value="6" class="rounded text-indigo-600 text-blue-600" checked><span class="ml-2 text-blue-600">토</span></label>
                    <label class="inline-flex items-center"><input type="checkbox" name="days[]" value="0" class="rounded text-indigo-600 text-red-600" checked><span class="ml-2 text-red-600">일</span></label>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">방송 시간</label>
                <input type="time" name="play_time" class="rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
            </div>
             <div class="flex items-center gap-2 mt-2">
                <input type="checkbox" name="exclude_holiday" id="exclude_holiday" value="1" class="rounded text-indigo-600 border-gray-300">
                <label for="exclude_holiday" class="text-sm text-gray-700">휴일(공휴일) 제외</label>
            </div>
        </div>
      </div>
      
      <div class="flex items-center gap-2 pt-4">
          <input type="checkbox" name="is_active" id="is_active" value="1" checked class="h-4 w-4 text-indigo-600 border-gray-300 rounded">
          <label for="is_active" class="block text-sm font-medium text-gray-700">활성화 (체크 해제 시 방송되지 않음)</label>
      </div>

    </section>

    <div class="pt-6 flex justify-end gap-3">
      <a href="?page=message/list" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">취소</a>
      <button type="submit" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700">
        <i class="fas fa-save mr-2"></i>저장 및 오디오 생성
      </button>
    </div>
  </form>
</div>

<script>
const voiceMap = {};
const DEFAULT_VOICE_ID = 'KlstlYt9VVf3zgie2Oht';
const PREFERRED_PROFILE_VOICE_ID = 'uyVNoMrnUku1dZyVEXwD';

$(function(){
  loadVoiceModels();

  $('#voice_model').on('change', function(){
      renderVoiceMeta($(this).val());
  });

  $('#voiceTestPlayBtn').on('click', function(){
      playVoiceTest();
  });

  // Toggle Reservation Options
  $('#is_reserved').on('change', function(){
      if($(this).is(':checked')) {
          $('#reservationOptions').removeClass('hidden');
          // If reserved is checked, repeat should be unchecked ideally, or allow both?
          // Usually mutually exclusive or can be both. Let's allow both.
      } else {
          $('#reservationOptions').addClass('hidden');
      }
  });

  // Toggle Repeat Options
  $('#is_repeat').on('change', function(){
      if($(this).is(':checked')) {
          $('#repeatOptions').removeClass('hidden');
      } else {
          $('#repeatOptions').addClass('hidden');
      }
  });

  // Submit Form
  $('#createForm').on('submit', function(e){
    e.preventDefault();
    const formData = $(this).serializeArray();
    const data = {};
    const days = [];
    
    // Default values
    data.is_reserved = 0;
    data.is_repeat = 0;
    data.exclude_holiday = 0;
    data.is_active = 0;

    formData.forEach(item => {
      if(item.name === 'days[]') {
        days.push(item.value);
      } else {
        data[item.name] = item.value;
      }
    });

    data.days_of_week = days;

    // Checkbox handling
    if($('#is_reserved').is(':checked')) data.is_reserved = 1;
    if($('#is_repeat').is(':checked')) data.is_repeat = 1;
    if($('#exclude_holiday').is(':checked')) data.exclude_holiday = 1;
    if($('#is_active').is(':checked')) data.is_active = 1;

    // Validations
    if(!data.voice_model) {
        alert('ElevenLabs 목소리 모델을 선택해주세요.'); return;
    }
    if(data.is_reserved == 1 && !data.play_datetime) {
        alert('예약 방송 날짜와 시간을 선택해주세요.'); return;
    }
    if(data.is_repeat == 1 && !data.play_time) {
        alert('반복 방송 시간을 입력해주세요.'); return;
    }

    const btn = $(this).find('button[type="submit"]');
    const originalText = btn.html();
    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-2"></i> 처리 중...');

    $.ajax({
      url: '/admin/api/index.php?resource=messages',
      type: 'POST',
      contentType: 'application/json',
      data: JSON.stringify(data),
      headers: buildAuthHeaders(),
      success: function(res){
        if(res.success) {
          alert('방송이 등록되었습니다.');
          location.href = '?page=message/list';
        } else {
          alert(res.message || '오류가 발생했습니다.');
          btn.prop('disabled', false).html(originalText);
        }
      },
      error: function(xhr){
        alert('서버 오류: ' + (xhr.responseJSON?.message || '알 수 없는 오류'));
        btn.prop('disabled', false).html(originalText);
      }
    });
  });
});

function getGenderLabel(gender){
  const g = String(gender || '').toLowerCase();
  if (g === 'female') return '여성';
  if (g === 'male') return '남성';
  return '미확인';
}

function getAgeLabel(age){
  const a = String(age || '').toLowerCase();
  if (a === 'young') return 'young';
  if (a === 'middle_aged') return 'middle_aged';
  if (a === 'old') return 'old';
  return 'unknown';
}

function escapeHtml(str){
  if (!str) return '';
  return String(str).replace(/[&<>"']/g, function(s){
    return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;'}[s];
  });
}

function setFallbackVoices(reason){
  const fallback = [{
    voice_id: DEFAULT_VOICE_ID,
    name: '기본 음성',
    gender: 'unknown',
    age: 'unknown',
    korean_supported: false,
    preview_url: ''
  }];

  populateVoiceSelect(fallback);
  $('#voiceLoadHint').text(reason || '보이스 API 호출에 실패하여 기본 음성만 표시합니다.');
}

function populateVoiceSelect(voices){
  const select = $('#voice_model');
  select.empty();
  Object.keys(voiceMap).forEach(k => delete voiceMap[k]);

  if (!Array.isArray(voices) || voices.length === 0) {
    setFallbackVoices('한국어 지원 보이스를 찾지 못해 기본 음성으로 대체했습니다.');
    return;
  }

  voices.forEach(function(v){
    const voiceId = String(v.voice_id || '').trim();
    if (!voiceId) return;

    voiceMap[voiceId] = v;
    const name = escapeHtml(v.name || voiceId);
    const gender = getGenderLabel(v.gender);
    const age = getAgeLabel(v.age);
    const support = v.korean_supported ? '한국어 지원' : '한국어 확인 필요';
    const optionLabel = `${name} | ${gender} | ${age} | ${support}`;
    select.append(`<option value="${escapeHtml(voiceId)}">${optionLabel}</option>`);
  });

  const hasPreferred = Object.prototype.hasOwnProperty.call(voiceMap, PREFERRED_PROFILE_VOICE_ID);
  const hasDefault = Object.prototype.hasOwnProperty.call(voiceMap, DEFAULT_VOICE_ID);
  const selectedId = hasPreferred
    ? PREFERRED_PROFILE_VOICE_ID
    : (hasDefault ? DEFAULT_VOICE_ID : select.find('option:first').val());
  select.val(selectedId);
  select.prop('disabled', false);
  renderVoiceMeta(selectedId);
}

function renderVoiceMeta(voiceId){
  const v = voiceMap[voiceId];
  if (!v) {
    $('#voiceMeta').addClass('hidden');
    return;
  }

  $('#voiceMeta').removeClass('hidden');
  $('#voiceGender').text(getGenderLabel(v.gender));
  $('#voiceAge').text(getAgeLabel(v.age));
  $('#voiceKoreanSupport').text(v.korean_supported ? '지원' : '미지원');

  const previewUrl = String(v.preview_url || '').trim();
  if (previewUrl) {
    $('#voicePreviewAudio').attr('src', previewUrl);
    $('#voicePreviewWrap').removeClass('hidden');
  } else {
    $('#voicePreviewAudio').removeAttr('src');
    $('#voicePreviewWrap').addClass('hidden');
  }
}

function loadVoiceModels(){
  $.ajax({
    url: '/admin/api/index.php?resource=messages&action=voices',
    type: 'GET',
    headers: buildAuthHeaders(),
    success: function(res){
      if (!res || !res.success || !Array.isArray(res.data)) {
        const detail = res && res.message ? ` (${res.message})` : '';
        setFallbackVoices('보이스 목록을 불러오지 못해 기본 음성만 표시합니다.' + detail);
        return;
      }
      if (res.data.length === 0) {
        setFallbackVoices('young + korean + female 조건 보이스가 없어 기본 음성으로 표시합니다.');
        return;
      }
      populateVoiceSelect(res.data);
      $('#voiceLoadHint').text('young + korean + female 조건 모델만 표시 중입니다.');
    },
    error: function(){
      setFallbackVoices();
    }
  });
}

function playVoiceTest(){
  const voiceModel = String($('#voice_model').val() || '').trim();
  const text = String($('#voiceTestText').val() || '').trim();

  if (!voiceModel) {
    alert('먼저 목소리 모델을 선택해주세요.');
    return;
  }
  if (!text) {
    alert('테스트용 한글 문장을 입력해주세요.');
    return;
  }

  const btn = $('#voiceTestPlayBtn');
  const originalHtml = btn.html();
  btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>생성 중...');

  $.ajax({
    url: '/admin/api/index.php?resource=messages&action=preview_tts',
    type: 'POST',
    contentType: 'application/json',
    data: JSON.stringify({ voice_model: voiceModel, text: text }),
    headers: buildAuthHeaders(),
    success: function(res){
      if (!res || !res.success || !res.data || !res.data.audio_path) {
        alert((res && res.message) ? res.message : '테스트 오디오 생성에 실패했습니다.');
        return;
      }

      const src = res.data.audio_path + (res.data.audio_path.indexOf('?') >= 0 ? '&' : '?') + 't=' + Date.now();
      $('#voiceTestAudio').attr('src', src);
      $('#voiceTestAudioWrap').removeClass('hidden');

      const audio = document.getElementById('voiceTestAudio');
      if (audio) {
        audio.load();
        audio.play().catch(function(){});
      }
    },
    error: function(xhr){
      alert('서버 오류: ' + (xhr.responseJSON?.message || '알 수 없는 오류'));
    },
    complete: function(){
      btn.prop('disabled', false).html(originalHtml);
    }
  });
}

function buildAuthHeaders(){
  const headers = {};
  headers['X-API-KEY'] = '<?php echo isset($currentUser) ? $currentUser->api_key : ""; ?>';
  return headers;
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
