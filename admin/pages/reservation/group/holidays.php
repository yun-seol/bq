<?php
$pageTitle = '단체예약 휴일 설정';
$pageSubtitle = '휴무(예약 불가일) 설정';
require_once __DIR__ . '/../../../config/config.php';
include __DIR__ . '/../../../includes/header.php';
?>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
  <div class="lg:col-span-2 bg-white shadow rounded-lg p-6">
    <div class="flex items-start justify-between mb-6">
      <div>
        <h2 class="text-2xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
        <p class="text-sm text-gray-500">달력에서 날짜를 클릭하여 휴일을 추가/해제할 수 있습니다. (기본: 월요일 휴무)</p>
      </div>
      <a href="?page=reservation/group/manage" class="px-3 py-2 border border-gray-300 rounded text-sm text-gray-700">현황</a>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <div class="space-y-5">
        <div>
          <h3 class="text-lg font-semibold mb-2">휴일 관리 방식</h3>
          <div class="p-4 bg-blue-50 border border-blue-200 rounded-lg">
            <p class="text-sm text-blue-900 mb-2">✓ 기본적으로 <strong>매주 월요일</strong>이 휴무입니다.</p>
            <p class="text-sm text-blue-900 mb-2">✓ <strong>토요일, 일요일</strong>은 정상 운영합니다.</p>
            <p class="text-sm text-blue-900 mb-2">✓ <strong>국가 공휴일</strong>도 정상 운영합니다.</p>
            <p class="text-sm text-blue-900">✓ 우측 달력에서 날짜를 <strong>클릭</strong>하여 휴일을 추가/해제할 수 있습니다.</p>
          </div>
        </div>

        <div>
          <h3 class="text-lg font-semibold mb-2">월요일 휴일 초기화</h3>
          <p class="text-xs text-gray-500 mb-2">2025년~2035년까지 모든 월요일을 휴일로 등록합니다.</p>
          <button id="btnSeedMondays" class="px-4 py-2 bg-green-600 text-white rounded text-sm hover:bg-green-700">월요일 휴일 일괄 등록</button>
        </div>

        <div class="pt-4">
          <h3 class="text-lg font-semibold mb-2">현재 등록된 휴일 목록</h3>
          <div id="holidayList" class="max-h-96 overflow-auto border rounded p-2 text-sm bg-white"></div>
          <p class="text-xs text-gray-500 mt-1">달력에서 날짜를 클릭하여 휴일을 추가/해제할 수 있습니다.</p>
        </div>
      </div>

      <div class="space-y-4">
        <div class="grid grid-cols-2 gap-3">
          <div>
            <label class="text-sm text-gray-600">연도</label>
            <input type="number" id="year" class="mt-1 block w-full rounded-md border-gray-300 text-sm" placeholder="예: 2025">
          </div>
          <div>
            <label class="text-sm text-gray-600">월</label>
            <input type="number" id="month" class="mt-1 block w-full rounded-md border-gray-300 text-sm" placeholder="1~12">
          </div>
        </div>
        <button id="btnReload" class="px-3 py-2 bg-gray-100 rounded text-sm">달력 새로고침</button>
      </div>
    </div>
  </div>

  <div class="bg-white shadow rounded-lg p-6">
    <div class="flex items-center justify-between mb-3">
      <h3 id="calTitle" class="text-lg font-semibold">달력</h3>
      <div class="flex items-center gap-2 text-sm">
        <button id="prevMon" class="px-2 py-1 border rounded">이전</button>
        <button id="nextMon" class="px-2 py-1 border rounded">다음</button>
      </div>
    </div>
    <div class="grid grid-cols-7 text-center text-xs text-gray-600 mb-2">
      <div>일</div><div>월</div><div>화</div><div>수</div><div>목</div><div>금</div><div>토</div>
    </div>
    <div id="calendar" class="grid grid-cols-7 gap-1"></div>
    <p class="mt-2 text-xs text-gray-500">클릭하여 휴일 추가/해제: <span class="px-2 py-0.5 rounded bg-red-100 text-red-700">휴일</span> <span class="px-2 py-0.5 rounded bg-white border border-gray-300">영업일</span></p>
  </div>
</div>
<script>
const state = {
  year: new Date().getFullYear(),
  month: new Date().getMonth()+1,
  holidays: new Set()
};

// Ensure DB schema once (best-effort)
try { fetch('/admin/api/reservation/ensure_schema.php', { credentials:'same-origin' }); } catch(e){}

// UI helpers
function q(id){ return document.getElementById(id); }

// 월요일 일괄 등록
q('btnSeedMondays').addEventListener('click', async ()=>{
  if (!confirm('2025년~2035년까지 모든 월요일을 휴일로 등록하시겠습니까?\n(기존 데이터는 삭제됩니다)')) return;
  try {
    const r = await fetch('/admin/api/reservation/holidays/seed_mondays_2025_2035.php', { 
      method:'POST', 
      credentials:'same-origin' 
    });
    const res = await r.json();
    if (res && res.success) {
      alert(`성공: ${res.message}\n등록된 개수: ${res.inserted_count}`);
      await loadYear(state.year);
    } else {
      alert('실패: ' + (res.error || '알 수 없는 오류'));
    }
  } catch(e) {
    alert('서버 오류: ' + e.message);
  }
});

// 연도별 휴일 데이터 로드
function loadYear(y){
  const year = y || state.year;
  return fetch(`/admin/api/reservation/holidays/get.php?year=${year}`)
    .then(r=>r.json())
    .then(res=>{
      if(!(res && res.success)) throw new Error(res && res.error || 'load failed');
      state.year = res.year;
      state.holidays = new Set(res.defaults || []);
      renderControls();
      renderCalendar();
      renderHolidayList();
    });
}

function renderControls(){
  q('year').value = state.year;
  q('month').value = state.month;
}

// 달력 렌더링
function renderCalendar(){
  const y = parseInt(q('year').value||state.year,10);
  const m = parseInt(q('month').value||state.month,10);
  state.year = y; state.month = Math.min(12, Math.max(1,m||1));
  q('calTitle').textContent = `${state.year}년 ${state.month}월`;
  const first = new Date(state.year, state.month-1, 1);
  const startW = first.getDay();
  const days = new Date(state.year, state.month, 0).getDate();
  const cal = q('calendar');
  cal.innerHTML='';

  const makeDate = d=> `${state.year}-${String(state.month).padStart(2,'0')}-${String(d).padStart(2,'0')}`;

  // draw empty cells
  for(let i=0;i<startW;i++){ const c=document.createElement('div'); cal.appendChild(c); }
  
  // draw days
  for(let d=1; d<=days; d++){
    const dateStr = makeDate(d);
    const isHoliday = state.holidays.has(dateStr);
    
    const cell = document.createElement('button');
    cell.type = 'button';
    cell.className = 'border rounded min-h-[64px] p-2 text-sm relative cursor-pointer hover:shadow-md transition';
    
    if (isHoliday) {
      cell.classList.add('bg-red-50', 'border-red-300');
    } else {
      cell.classList.add('bg-white', 'hover:bg-gray-50');
    }
    
    cell.innerHTML = `<div class="font-medium text-lg">${d}</div>`;
    if (isHoliday) {
      cell.innerHTML += `<div class="text-xs text-red-600 mt-1">휴일</div>`;
    }
    
    // 클릭 이벤트: 휴일 토글
    cell.addEventListener('click', async ()=>{
      await toggleHoliday(dateStr);
    });
    
    cal.appendChild(cell);
  }
}

// 휴일 토글 함수
async function toggleHoliday(dateStr) {
  try {
    const r = await fetch('/admin/api/reservation/holidays/toggle_date.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ date: dateStr }),
      credentials: 'same-origin'
    });
    const res = await r.json();
    
    if (res && res.success) {
      // 상태 업데이트
      if (res.action === 'added') {
        state.holidays.add(dateStr);
      } else if (res.action === 'removed') {
        state.holidays.delete(dateStr);
      }
      renderCalendar();
      renderHolidayList();
    } else {
      alert('오류: ' + (res.error || '알 수 없는 오류'));
    }
  } catch(e) {
    alert('서버 오류: ' + e.message);
  }
}

// 달력 네비게이션
q('prevMon').addEventListener('click', ()=>{ 
  let m=state.month-1, y=state.year; 
  if(m<1){ m=12; y--; } 
  state.month=m; state.year=y; 
  q('year').value=y; q('month').value=m; 
  loadYear(state.year);
});

q('nextMon').addEventListener('click', ()=>{ 
  let m=state.month+1, y=state.year; 
  if(m>12){ m=1; y++; } 
  state.month=m; state.year=y; 
  q('year').value=y; q('month').value=m; 
  loadYear(state.year);
});

q('btnReload').addEventListener('click', ()=>{ 
  state.year=parseInt(q('year').value||state.year,10); 
  state.month=parseInt(q('month').value||state.month,10); 
  loadYear(state.year);
});

// 휴일 목록 렌더링
function renderHolidayList(){
  const box = q('holidayList');
  if (!box) return;
  
  const y = state.year;
  const m = state.month;
  const mm = String(m).padStart(2,'0');
  
  // 현재 월의 휴일만 필터링
  const monthHolidays = Array.from(state.holidays)
    .filter(d => d.startsWith(`${y}-${mm}-`))
    .sort();
  
  if (!monthHolidays.length) {
    box.innerHTML = '<div class="text-gray-500 p-2">해당 월의 휴일이 없습니다.</div>';
    return;
  }
  
  box.innerHTML = monthHolidays.map(date => {
    const dayOfWeek = ['일', '월', '화', '수', '목', '금', '토'][new Date(date).getDay()];
    return `<div class="flex items-center justify-between border-b last:border-b-0 py-2 px-1">
      <span class="text-sm">${date} (${dayOfWeek})</span>
      <button type="button" class="text-xs text-red-600 hover:text-red-800" onclick="removeHoliday('${date}')">삭제</button>
    </div>`;
  }).join('');
}

// 휴일 삭제 (전역 함수)
window.removeHoliday = async function(dateStr) {
  if (!confirm(`${dateStr}을(를) 휴일에서 제거하시겠습니까?`)) return;
  await toggleHoliday(dateStr);
};

// 초기 로드
loadYear(new Date().getFullYear()).catch(()=>alert('휴무 설정을 불러오지 못했습니다.'));
</script>
<?php include __DIR__ . '/../../../includes/footer.php'; ?>
