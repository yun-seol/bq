<?php
$pageTitle = '단체예약 현황';
$pageSubtitle = '날짜별 회차 정원/예약 및 예약자 목록 확인';
require_once __DIR__ . '/../../../config/config.php';
include __DIR__ . '/../../../includes/header.php';
?>
<div class="bg-white shadow rounded-lg p-6">
  <div class="flex items-start justify-between mb-6">
    <div>
      <h2 class="text-2xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
      <p class="text-sm text-gray-500">날짜를 선택하면 해당 일자의 회차별 정원/예약/잔여와 예약자 상세를 볼 수 있습니다.</p>
    </div>
  </div>

  <div class="mb-4 flex items-end gap-2">
    <div>
      <label class="block text-sm font-medium text-gray-700 mb-1">날짜 선택</label>
      <input type="date" id="stDate" class="border rounded px-3 py-2" />
    </div>
    <button id="btnView" class="px-3 py-2 bg-indigo-600 text-white rounded">보기</button>
  </div>

  <div id="closedInfo" class="hidden p-3 mb-4 rounded bg-red-50 text-red-700 text-sm">해당 날짜는 휴일(또는 대체휴무)로 설정되어 회차를 운영할 수 없습니다.</div>

  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3 mb-6" id="sumCards"></div>

  <div class="overflow-auto">
    <table class="min-w-full text-sm border" id="resvTable">
      <thead>
        <tr class="bg-gray-50">
          <th class="border px-2 py-1 text-left">번호</th>
          <th class="border px-2 py-1 text-left">회차</th>
          <th class="border px-2 py-1 text-left">이름</th>
          <th class="border px-2 py-1 text-left">연락처</th>
          <th class="border px-2 py-1 text-left">단체</th>
          <th class="border px-2 py-1 text-left">인원(어/청/일)</th>
          <th class="border px-2 py-1 text-left">첨부</th>
          <th class="border px-2 py-1 text-left">상태</th>
          <th class="border px-2 py-1 text-left">접수일</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>
  </div>
</div>

<script>
(async function(){
  try { await fetch('/admin/api/reservation/ensure_schema.php', { credentials:'same-origin' }); } catch(e){}
  const stDate = document.getElementById('stDate');
  const btnView = document.getElementById('btnView');
  const sumCards = document.getElementById('sumCards');
  const resvBody = document.querySelector('#resvTable tbody');
  const closedInfo = document.getElementById('closedInfo');

  async function isClosed(dateStr){
    const w = await (await fetch('/admin/api/reservation/weekly_get.php', { credentials:'same-origin' })).json();
    const map = {}; (w.items||[]).forEach(it=> map[it.weekday]=it.is_closed);
    const dt = new Date(dateStr);
    const y = dt.getFullYear(); const m = (dt.getMonth()+1).toString().padStart(2,'0'); const d = dt.getDate().toString().padStart(2,'0');
    const list = await (await fetch(`/admin/api/reservation/holidays_list.php?year=${y}&month=${parseInt(m)}`, { credentials:'same-origin' })).json();
    const holidays = new Set((list.items||[]).map(x=>x.holiday_date));
    const wd = dt.getDay();
    if (holidays.has(`${y}-${m}-${d}`)) return true;
    if (map[wd] === 1) return true;
    if (wd === 2) {
      const mon = new Date(dt); mon.setDate(dt.getDate()-1);
      const my = mon.getFullYear(); const mm = (mon.getMonth()+1).toString().padStart(2,'0'); const md = mon.getDate().toString().padStart(2,'0');
      if (map[1] === 1 && holidays.has(`${my}-${mm}-${md}`)) return true;
    }
    return false;
  }

  async function view(){
    const d = stDate.value; if (!d){ alert('날짜를 선택하세요'); return; }
    closedInfo.classList.add('hidden');
    if (await isClosed(d)) closedInfo.classList.remove('hidden');

    const [resvResp, tsResp] = await Promise.all([
      fetch(`/admin/api/reservation/reservations_by_date.php?date=${d}`, { credentials:'same-origin' }),
      fetch(`/admin/api/reservation/timeslots_get.php?date=${d}`, { credentials:'same-origin' })
    ]);
    const resv = await resvResp.json();
    const ts = await tsResp.json();
    renderSummary(resv.summary||{}, ts.timeslots_list||[]);
    renderTable(resv.items||[]);
  }

  function renderSummary(sum, list){
    sumCards.innerHTML = '';
    if (list.length === 0){
      ['09-11','11-13','13-15','15-17'].forEach(code=>{
        card(code, sum[code]?.total||0, 0, 0, null, null);
      });
      return;
    }
    list.forEach(item=>{
      const code = item.slot_code || '';
      const cap = parseInt(item.capacity||0,10);
      const res = parseInt(sum[code]?.total||0,10);
      const left = Math.max(0, cap - res);
      card(code, res, cap, left, item.start_time, item.end_time);
    });
  }

  function card(code, reserved, cap, left, st, et){
    const el = document.createElement('div');
    el.className = 'border rounded p-4';
    const timeLabel = st && et ? `${st} ~ ${et}` : code.replace('-',':')+'시';
    el.innerHTML = `<div class="text-sm text-gray-500 mb-1">${timeLabel}</div>
                    <div class="text-lg font-semibold">예약 ${reserved} / 정원 ${cap} / 잔여 ${left}</div>`;
    sumCards.appendChild(el);
  }

  function renderTable(items){
    resvBody.innerHTML = '';
    items.forEach(it=>{
      const tr = document.createElement('tr');
      const a = it.attachment_path ? `<a href="${it.attachment_path}" target="_blank" class="text-indigo-600 underline">파일</a>` : '';
      tr.innerHTML = `<td class=\"border px-2 py-1\">${it.id}</td>
                      <td class=\"border px-2 py-1\">${it.slot_code||''}</td>
                      <td class=\"border px-2 py-1\">${it.name||''}</td>
                      <td class=\"border px-2 py-1\">${it.phone||it.mobile||it.tel||''}</td>
                      <td class=\"border px-2 py-1\">${it.group_name||''}</td>
                      <td class=\"border px-2 py-1\">${it.people_count||0} (${it.child_count||0}/${it.teen_count||0}/${it.adult_count||0})</td>
                      <td class=\"border px-2 py-1\">${a}</td>
                      <td class=\"border px-2 py-1\">${it.status||''}</td>
                      <td class=\"border px-2 py-1\">${(it.created_at||'').toString().replace('T',' ').replace('Z','')}</td>`;
      resvBody.appendChild(tr);
    });
  }

  btnView.addEventListener('click', view);
})();
</script>
