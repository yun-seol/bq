<?php
$pageTitle = '방송 관리';
$pageSubtitle = '방송 수정';
include __DIR__ . '/../../includes/header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    echo "<script>alert('잘못된 접근입니다.'); location.href='?page=message/list';</script>";
    exit;
}
?>

<div class="bg-white shadow rounded-lg p-6 max-w-4xl">
  <div class="flex justify-between items-start mb-6">
    <div>
      <h2 class="text-xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
      <p class="text-sm text-gray-500 mt-1">방송 내용을 수정하거나 일정을 변경합니다.</p>
    </div>
    <a href="?page=message/list" class="text-sm text-gray-600 hover:text-gray-900"><i class="fas fa-list mr-1"></i>목록으로</a>
  </div>

  <form id="editForm" class="space-y-8 divide-y divide-gray-100">
    <input type="hidden" name="id" value="<?php echo $id; ?>">
    <section class="space-y-4">
      <div class="flex items-center justify-between">
        <h3 class="text-lg font-semibold text-gray-900">기본 정보</h3>
      </div>
      <div class="space-y-4">
        <div>
          <label for="title" class="block text-sm font-medium text-gray-700">방송 제목<span class="text-red-500">*</span></label>
          <input type="text" name="title" id="title" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" required>
        </div>
        <div>
          <label for="content" class="block text-sm font-medium text-gray-700">방송 문구 (수정 시 오디오 재생성)<span class="text-red-500">*</span></label>
          <textarea name="content" id="content" rows="5" class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500" required></textarea>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700">현재 오디오</label>
            <div id="audioPreview" class="mt-2 text-sm text-gray-500">로딩 중...</div>
        </div>
        <div>
            <p class="text-sm text-gray-500">작성일: <span id="created_at"></span></p>
            <p class="text-sm text-gray-500">수정일: <span id="updated_at"></span></p>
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
                    <label class="inline-flex items-center"><input type="radio" name="season" value="all" class="form-radio text-indigo-600"><span class="ml-2">사계절(전체)</span></label>
                    <label class="inline-flex items-center"><input type="radio" name="season" value="summer" class="form-radio text-indigo-600"><span class="ml-2">하절기(6~8월)</span></label>
                    <label class="inline-flex items-center"><input type="radio" name="season" value="winter" class="form-radio text-indigo-600"><span class="ml-2">동절기(12~2월)</span></label>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">요일 선택</label>
                <div class="flex flex-wrap gap-4">
                    <label class="inline-flex items-center"><input type="checkbox" name="days[]" value="1" class="rounded text-indigo-600"><span class="ml-2">월</span></label>
                    <label class="inline-flex items-center"><input type="checkbox" name="days[]" value="2" class="rounded text-indigo-600"><span class="ml-2">화</span></label>
                    <label class="inline-flex items-center"><input type="checkbox" name="days[]" value="3" class="rounded text-indigo-600"><span class="ml-2">수</span></label>
                    <label class="inline-flex items-center"><input type="checkbox" name="days[]" value="4" class="rounded text-indigo-600"><span class="ml-2">목</span></label>
                    <label class="inline-flex items-center"><input type="checkbox" name="days[]" value="5" class="rounded text-indigo-600"><span class="ml-2">금</span></label>
                    <label class="inline-flex items-center"><input type="checkbox" name="days[]" value="6" class="rounded text-indigo-600 text-blue-600"><span class="ml-2 text-blue-600">토</span></label>
                    <label class="inline-flex items-center"><input type="checkbox" name="days[]" value="0" class="rounded text-indigo-600 text-red-600"><span class="ml-2 text-red-600">일</span></label>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">방송 시간</label>
                <input type="time" name="play_time" id="play_time" class="rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500">
            </div>
             <div class="flex items-center gap-2 mt-2">
                <input type="checkbox" name="exclude_holiday" id="exclude_holiday" value="1" class="rounded text-indigo-600 border-gray-300">
                <label for="exclude_holiday" class="text-sm text-gray-700">휴일(공휴일) 제외</label>
            </div>
        </div>
      </div>

      <div class="flex items-center gap-2 pt-4">
          <input type="checkbox" name="is_active" id="is_active" value="1" class="h-4 w-4 text-indigo-600 border-gray-300 rounded">
          <label for="is_active" class="block text-sm font-medium text-gray-700">활성화</label>
      </div>
    </section>

    <div class="pt-6 flex justify-end gap-3">
      <a href="?page=message/list" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50">취소</a>
      <button type="button" id="deleteBtn" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-red-600 bg-white hover:bg-red-50">삭제</button>
      <button type="submit" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700">
        <i class="fas fa-save mr-2"></i>수정 저장
      </button>
    </div>
  </form>
</div>

<script>
const id = <?php echo $id; ?>;

$(function(){
  loadItem();

  // Toggle handlers
  $('#is_reserved').on('change', function(){
      if($(this).is(':checked')) $('#reservationOptions').removeClass('hidden');
      else $('#reservationOptions').addClass('hidden');
  });

  $('#is_repeat').on('change', function(){
      if($(this).is(':checked')) $('#repeatOptions').removeClass('hidden');
      else $('#repeatOptions').addClass('hidden');
  });

  // Submit Form
  $('#editForm').on('submit', function(e){
    e.preventDefault();

    const data = {
        title: $('#title').val(),
        content: $('#content').val(),
        is_reserved: $('#is_reserved').is(':checked') ? 1 : 0,
        play_datetime: $('#play_datetime').val(),
        is_repeat: $('#is_repeat').is(':checked') ? 1 : 0,
        season: $('input[name="season"]:checked').val(),
        play_time: $('#play_time').val(),
        exclude_holiday: $('#exclude_holiday').is(':checked') ? 1 : 0,
        is_active: $('#is_active').is(':checked') ? 1 : 0,
        days_of_week: []
    };

    $('input[name="days[]"]:checked').each(function(){
        data.days_of_week.push($(this).val());
    });
    
    // Validations
    if(data.is_reserved && !data.play_datetime) { alert('예약 시간을 입력해주세요.'); return; }
    if(data.is_repeat && !data.play_time) { alert('반복 시간을 입력해주세요.'); return; }

    const btn = $(this).find('button[type="submit"]');
    const originalText = btn.html();
    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-2"></i> 처리 중...');

    $.ajax({
      url: '/admin/api/index.php?resource=messages&id=' + id + '&_method=PUT',
      type: 'POST',
      contentType: 'application/json',
      data: JSON.stringify(data),
      headers: $.extend({}, buildAuthHeaders(), { 'X-HTTP-Method-Override': 'PUT' }),
      success: function(res){
        if(res.success) {
          alert('수정되었습니다.');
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
  
  $('#deleteBtn').on('click', function(){
    if(!confirm('정말 삭제하시겠습니까?')) return;
    $.ajax({
        url: '/admin/api/index.php?resource=messages&id=' + id + '&_method=DELETE', 
        type: 'POST',
        headers: $.extend({}, buildAuthHeaders(), { 'X-HTTP-Method-Override': 'DELETE' }),
        success: function(res){
            if(res.success) { alert('삭제되었습니다.'); location.href='?page=message/list'; }
            else { alert(res.message); }
        }
    });
  });
});

function loadItem(){
  $.ajax({
    url: '/admin/api/?resource=messages&id=' + id,
    type: 'GET',
    headers: buildAuthHeaders(),
    success: function(res){
      if(!res.success) { alert('데이터를 불러오지 못했습니다.'); return; }
      const item = res.data;
      
      $('#title').val(item.title);
      $('#content').val(item.content);
      $('#created_at').text(item.created_at || '-');
      $('#updated_at').text(item.updated_at || '-');

      // Reservation
      if(item.is_reserved == 1) {
          $('#is_reserved').prop('checked', true).trigger('change');
          if(item.play_datetime) $('#play_datetime').val(item.play_datetime.replace(' ', 'T').substring(0,16));
      }
      
      // Repeat
      if(item.is_repeat == 1) {
          $('#is_repeat').prop('checked', true).trigger('change');
          if(item.season) $(`input[name="season"][value="${item.season}"]`).prop('checked', true);
          if(item.play_time) $('#play_time').val(item.play_time.substring(0,5));
          if(item.exclude_holiday == 1) $('#exclude_holiday').prop('checked', true);
          
          if(item.days_of_week) {
            const days = item.days_of_week.split(',');
            days.forEach(d => $(`input[name="days[]"][value="${d}"]`).prop('checked', true));
          }
      }
      
      // Audio Preview
      if(item.audio_path) {
        $('#audioPreview').html(`<audio controls src="${item.audio_path}"></audio> <br><span class="text-xs text-gray-400">${item.audio_path}</span>`);
      } else {
        $('#audioPreview').text('오디오 파일 없음');
      }
      
      // Active
      $('#is_active').prop('checked', item.is_active == 1);
    },
    error: function(){ alert('서버 오류'); }
  });
}

function buildAuthHeaders(){
  const headers = {};
  headers['X-API-KEY'] = '<?php echo (isset($currentUser) && is_object($currentUser) && isset($currentUser->api_key)) ? $currentUser->api_key : (defined("API_KEY") ? API_KEY : ""); ?>';
  return headers;
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
