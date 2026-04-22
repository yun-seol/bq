<?php
$pageTitle = '방송 관리';
$pageSubtitle = '방송 상세';
include __DIR__ . '/../../includes/header.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$id) {
    echo "<script>alert('잘못된 접근입니다.'); location.href='?page=message/list';</script>";
    exit;
}
?>

<div class="bg-white shadow rounded-lg p-6 max-w-4xl mx-auto">
  <div class="flex justify-between items-center mb-6">
    <div>
      <h2 class="text-xl font-semibold text-gray-900" id="viewTitle"><?php echo $pageSubtitle; ?></h2>
      <p class="text-sm text-gray-500 mt-1">등록된 안내 방송의 상세 정보입니다.</p>
    </div>
    <div class="flex space-x-2">
       <a href="?page=message/list" class="inline-flex items-center px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
         <i class="fas fa-list mr-2"></i> 목록
       </a>
       <a href="?page=message/edit&id=<?php echo $id; ?>" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
         <i class="fas fa-edit mr-2"></i> 수정
       </a>
       <button id="deleteBtn" class="inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500">
         <i class="fas fa-trash-alt mr-2"></i> 삭제
       </button>
    </div>
  </div>

  <div class="border-t border-gray-200">
    <dl>
      <div class="bg-gray-50 px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
        <dt class="text-sm font-medium text-gray-500">방송 제목</dt>
        <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2" id="title">로딩 중...</dd>
      </div>
      <div class="bg-white px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
        <dt class="text-sm font-medium text-gray-500">방송 내용</dt>
        <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2 whitespace-pre-wrap" id="content">-</dd>
      </div>
      <div class="bg-gray-50 px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
        <dt class="text-sm font-medium text-gray-500">오디오 파일 (TTS)</dt>
        <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2" id="audioContainer">
             <span class="text-gray-400">파일 없음</span>
        </dd>
      </div>
      <div class="bg-white px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
        <dt class="text-sm font-medium text-gray-500">상태</dt>
        <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2" id="status">-</dd>
      </div>
      
      <!-- Reservation Info -->
      <div class="bg-gray-50 px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6 hidden" id="reservationRow">
        <dt class="text-sm font-medium text-gray-500">예약 정보</dt>
        <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2" id="reservationDetail">-</dd>
      </div>

       <!-- Repeat Info -->
      <div class="bg-white px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6 hidden" id="repeatRow">
        <dt class="text-sm font-medium text-gray-500">반복 설정</dt>
        <dd class="mt-1 text-sm text-gray-900 sm:mt-0 sm:col-span-2" id="repeatDetail">-</dd>
      </div>

       <div class="bg-gray-50 px-4 py-5 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-6">
        <dt class="text-sm font-medium text-gray-500">시스템 정보</dt>
        <dd class="mt-1 text-sm text-gray-500 sm:mt-0 sm:col-span-2">
            <div>작성일: <span id="created_at">-</span></div>
            <div>수정일: <span id="updated_at">-</span></div>
            <div id="lastPlayedRow" class="hidden text-green-600 mt-1">최근 방송: <span id="last_played_at">-</span></div>
        </dd>
      </div>
    </dl>
  </div>
</div>

<script>
const id = <?php echo $id; ?>;

$(function(){
    loadItem();

    $('#deleteBtn').on('click', function(){
        if(!confirm('정말 삭제하시겠습니까?')) return;
        $.ajax({
            url: '/admin/api/index.php?resource=messages&id=' + id,
            type: 'DELETE',
            headers: buildAuthHeaders(),
            success: function(res){
                if(res.success) { alert('삭제되었습니다.'); location.href='?page=message/list'; }
                else { alert(res.message); }
            },
            error: function(){ alert('서버 오류'); }
        });
    });
});

function loadItem(){
    $.ajax({
        url: '/admin/api/index.php?resource=messages&id=' + id,
        type: 'GET',
        headers: buildAuthHeaders(),
        success: function(res){
            if(!res.success) { alert('데이터를 불러오지 못했습니다.'); return; }
            const item = res.data;
            
            $('#viewTitle').text(item.title);
            $('#title').text(item.title);
            $('#content').text(item.content);
            
            // Audio
            if(item.audio_path) {
                $('#audioContainer').html(`
                    <audio controls class="w-full max-w-md mb-2">
                        <source src="${item.audio_path}" type="audio/mpeg">
                        <source src="${item.audio_path.replace('.mp3', '.wav')}" type="audio/wav">
                        브라우저가 오디오 재생을 지원하지 않습니다.
                    </audio>
                    <div class="text-xs text-gray-400 break-all">${item.audio_path}</div>
                    <a href="${item.audio_path}" download class="text-indigo-600 hover:underline text-xs mt-1 inline-block">다운로드</a>
                `);
            }

            // Status
            $('#status').html(item.is_active == 1 
                ? '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">활성</span>' 
                : '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-gray-100 text-gray-800">비활성</span>');

            // Reservation
            if(item.is_reserved == 1) {
                $('#reservationRow').removeClass('hidden');
                $('#reservationDetail').html(`
                    <div class="font-medium text-blue-600">${item.play_datetime}</div>
                    <div class="text-xs text-gray-500 mt-1">지정된 시간에 1회 방송됩니다.</div>
                `);
            }

            // Repeat
            if(item.is_repeat == 1) {
                $('#repeatRow').removeClass('hidden');
                let seasonText = '전체 (사계절)';
                if(item.season === 'winter') seasonText = '동절기 (12~2월)';
                else if(item.season === 'summer') seasonText = '하절기 (6~8월)';
                else if(item.season === 'spring') seasonText = '봄 (3~5월)';
                else if(item.season === 'fall') seasonText = '가을 (9~11월)';

                const days = item.days_of_week ? item.days_of_week.split(',').map(d => getDayName(d)).join(', ') : '매일';
                const holidayInfo = item.exclude_holiday == 1 ? '<span class="text-red-600 font-bold ml-2">⛔ 휴일 제외</span>' : '';

                $('#repeatDetail').html(`
                    <div class="grid grid-cols-1 gap-2 text-sm">
                        <div><span class="font-medium w-20 inline-block">계절:</span> ${seasonText}</div>
                        <div><span class="font-medium w-20 inline-block">요일:</span> ${days}</div>
                        <div><span class="font-medium w-20 inline-block">시간:</span> <span class="text-indigo-600 font-bold">${item.play_time ? item.play_time.substring(0,5) : '-'}</span></div>
                        <div>${holidayInfo}</div>
                    </div>
                `);
            }

            // Dates
            $('#created_at').text(item.created_at || '-');
            $('#updated_at').text(item.updated_at || '-');
            
            if(item.last_played_at) {
                $('#lastPlayedRow').removeClass('hidden');
                $('#last_played_at').text(item.last_played_at);
            }
        },
        error: function(){ 
            $('#viewTitle').text('오류 발생');
            $('#content').text('데이터를 불러오는 중 오류가 발생했습니다.');
        }
    });
}

function getDayName(d) {
  const map = { '0':'일', '1':'월', '2':'화', '3':'수', '4':'목', '5':'금', '6':'토' };
  return map[d] || d;
}

function buildAuthHeaders(){
  const headers = {};
  headers['X-API-KEY'] = '<?php echo isset($currentUser) ? $currentUser->api_key : ""; ?>';
  return headers;
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
