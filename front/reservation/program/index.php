<?php
require_once '../../includes/config.php';
include_once __DIR__ . '/../../includes/header.php';
include_once __DIR__ . '/../../includes/page-hero.php';
// 컨텐츠 버퍼링 시작
ob_start();
?>

<div class="content-section" id="boards-header">
  <div class="container">
  <h1 class="board-title">단체 예약</h1>
  <p class="board-subtitle">예약 전 이용안내를 확인해주세요. 단체는 20인이상이 방문 시 예약 가능합니다.</p>
  <div class="fee-inline" style="margin:6px 0 12px; font-size:14px; color:#111827; display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
    <span id="feeInfoText">이용금액 정보를 불러오는 중...</span>
    <button type="button" id="btnOpenExempt" class="btn" style="border:1px solid #e5e7eb;background:var(--color-main);color:#fff;padding:6px 10px;border-radius:6px;cursor:pointer;">입장료 면제 기준</button>
  </div>
    <div class="content-grid">
      <main class="main-content">
      
        <div class="resv-layout">
          <div class="cal-card">
            <div class="cal-header">
              <button type="button" class="cal-nav" id="btnPrev" aria-label="이전 달">◀</button>
              <div class="cal-title" id="calTitle">YYYY년 M월</div>
              <div class="cal-actions">
                <label class="wknd-toggle"><input type="checkbox" id="toggleWeekend" /> </label>
                <button type="button" class="cal-nav" id="btnNext" aria-label="다음 달">▶</button>
              </div>
            </div>
            <div class="cal-grid cal-dow">
              <div>일</div><div>월</div><div>화</div><div>수</div><div>목</div><div>금</div><div>토</div>
            </div>
            <div class="cal-grid" id="calGrid"></div>
            <div class="cal-legend">
              <span class="legend available">예약 가능</span>
              <span class="legend closed">휴무/불가</span>
              <span class="legend soldout">마감</span>
            </div>

            
          </div>
          
          <!-- Exemption Modal -->
          <div id="exemptOverlay" class="modal-overlay" hidden></div>
          <div id="exemptModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="exemptTitle" hidden>
            <div class="modal-header">
              <h3 id="exemptTitle">입장료 면제 기준</h3>
              <button type="button" class="modal-close" id="exemptClose" aria-label="닫기">✕</button>
            </div>
            <div class="modal-body">
              <div class="message">
                <ul>
                  <li>1. 국빈，외교사절단 및 그 수행자</li>
                  <li>2. 4세 미만 및 65세 이상인 사람</li>
                  <li>3. 공무수행을 위하여 출입하는 사람</li>
                  <li>4. 「장애인복지법」에 따라 등록된 장애인으로서 장애인 복지카드를 소지한 사람. 이 경우 동행 보호자 1명을 포함한다.</li>
                  <li>5. 「국민기초생활 보장법」에 따른 수급자</li>
                  <li>6. 「국가유공자 등 예우 및 지원에 관한 법률」에 따라 등록된 국가유 공자와 그 유족 또는 가족</li>
                  <li>7. 「독립유공자예우에 관한 법률」에 따라 등록된 독립유공자와 그 유 족 또는 가족</li>
                  <li>8. 「참전유공자 예우 및 단체설립에 관한 법률」에 따라 등록된 참전 유공자</li>
                  <li>9. 「고엽제후유의증 등 환자지원 및 단체설립에 관한 법률」에 따른 고엽제후유증환자，고엽제후유의증환자 및 고엽제후유증 2세 환자</li>
                  <li>10. 「5、18민주유공자예우 및 단체설립에 관한 법률」에 따라 등록된 5、18민주유공자와 그 유족 또는 가족</li>
                  <li>11. 「특수임무유공자 예우 및 단체설립에 관한 법률」에 따라 등록된 특수임무유공자와 그 유족 또는 가족</li>
                  <li>12. 「의사상자 등 예우 및 지원에 관한 법률」에 따른 의상자와 그 유 족 또는 가족</li>
                  <li>13. 「국군포로의 송환 및 대우 등에 관한 법률」에 따라 등록된 등록 포로와 포로가족</li>
                  <li>14. 「포항시 병역명문가 예우 및 지원에 관한 조례」제6조에 따른 예우대상자와 예우대상자 가족</li>
                  <li>15. 「보훈보상대상자 지원에 관한 법률」제2조에 따른 보훈보상대 상자와 그 유족 또는 가족</li>
                  <li>16. 그 밖에 시장이 입장료의 면제가 필요하다고 인정하는 자</li>
                </ul>
              </div>
            </div>
          </div>

        <!-- Overlay + Sliding Panel -->
        <div class="panel-overlay" id="panelOverlay" hidden></div>
        <aside class="resv-panel" id="resvPanel" aria-hidden="true" role="dialog" aria-modal="true">
          <div class="panel-header">
            <div class="panel-title">
              <div class="panel-date" id="panelDate">-</div>
              <div class="panel-sub">원하는 회차를 선택하고 정보를 입력하세요</div>
            </div>
            <button class="panel-close" id="panelClose" aria-label="닫기">✕</button>
          </div>
          <div class="panel-body">
            <div class="slot-list" id="slotList"></div>
            <hr class="divider" />

            <form id="bookingForm" class="booking-form" hidden enctype="multipart/form-data">
              <h3 class="form-title">예약 정보 입력</h3>
              <div class="form-row" id="slotInfoRow" hidden>
                <label>선택한 회차</label>
                <div id="slotInfoText" style="font-size:14px;color:#334155;">
                  -
                </div>
              </div>
              <div class="form-row">
                <label for="bk_name">예약자 이름</label>
                <input type="text" id="bk_name" required />
              </div>
              
                <div class="form-row">
                  <label for="bk_phone">휴대폰번호</label>
                  <input type="tel" id="bk_phone" required placeholder="예: 010-0000-0000" />
                </div>
                <div class="form-row">
                  <label for="bk_tel">전화번호(선택)</label>
                  <input type="tel" id="bk_tel" placeholder="선택 입력" />
                </div>
              
              <div class="form-row">
                <label for="bk_group">단체명</label>
                <input type="text" id="bk_group" placeholder="학교/기관명 등" />
              </div>
              
              <div id="pricingInputsContainer">
                <!-- 동적으로 생성되는 인원 입력 필드 -->
              </div>

              <div class="form-row">
                <label for="bk_free">무료 인원</label>
                <input type="number" id="bk_free" min="0" value="0" />
              </div>
              
                <div class="form-row">
                  <label for="bk_people">총 인원</label>
                  <div style="flex:1;display:grid;gap:6px;">
                    <input type="number" id="bk_people" min="1" value="1" required />
                    <div id="bk_people_help" style="font-size:12px;color:#64748b;">잔여 인원: -</div>
                  </div>
                </div>
              </div>
              <div class="form-row">
                <label>요금</label>
                <div id="amountPreview" style="font-size:16px;color:#334155;font-weight:700;">-</div>
              </div>
              <div class="form-row" id="minPeopleWarning" style="display:none;">
                <div style="flex:1;padding:10px;background:#fef3c7;border:1px solid #fbbf24;border-radius:8px;font-size:13px;color:#92400e;">
                  ⚠ 단체 예약은 20명 이상만 가능합니다.
                </div>
              </div>
              <!-- <div class="form-row">
                <label for="bk_attach">첨부파일</label>
                <input type="file" id="bk_attach" />
              </div> -->
              <div class="form-actions">
                <button type="submit" class="btn-primary">예약 신청</button>
              </div>
            </form>
          </div>
        </aside>

        <style>
          /* Simple modal */
          .modal-overlay{ position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:1000; opacity:0; transition:opacity .2s ease; }
          .modal{ position:fixed; z-index:1001; top:50%; left:50%; transform:translate(-50%,-50%) scale(.98); background:#fff; width:min(680px,92%); border-radius:12px; box-shadow:0 18px 48px rgba(0,0,0,.25); opacity:0; transition:opacity .2s ease, transform .2s ease; }
          .modal-header{ display:flex; align-items:center; justify-content:space-between; padding:12px 14px; border-bottom:1px solid #eef2f7; }
          .modal-body{ padding:14px; max-height:70vh; overflow:auto; }
          .modal-body .message{ line-height:1.8; font-size:0.75rem ;}
          .modal-close{ background:transparent; border:0; font-size:18px; line-height:1; cursor:pointer; color:#334155; }
          .modal-overlay.is-open{ opacity:1; }
          .modal.is-open{ opacity:1; transform:translate(-50%,-50%) scale(1); }
          /* Layout */
          .resv-layout { display:grid; grid-template-columns:1fr; gap:20px; }
          @media (min-width: 1024px){ .resv-layout { grid-template-columns:1fr; } }
          .cal-card { background:#fff; border-radius:12px; padding:16px; box-shadow:0 2px 10px rgba(0,0,0,.06); }

          /* Calendar */
          .cal-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:8px; }
          .cal-title { font-weight:700; font-size:18px; }
          .cal-nav { border:1px solid #e5e7eb; background:#f9fafb; border-radius:8px; padding:6px 10px; cursor:pointer; }
          .cal-grid { display:grid; grid-template-columns:repeat(7,1fr); gap:6px; }
          .cal-dow { color:#6b7280; margin-bottom:6px; }
          .cal-dow > div { text-align:center; font-size:12px; padding:6px 0; }
          .cal-actions { display:flex; align-items:center; gap:8px; }
          .wknd-toggle { display:flex; align-items:center; gap:6px; font-size:12px; color:#334155; }
          .day { border:1px solid #e5e7eb; border-radius:10px; min-height:72px; background:#fff; padding:6px; display:flex; align-items:flex-start; justify-content:flex-start; font-size:14px; position:relative; transition: box-shadow .15s ease, transform .15s ease; }
          .day .num { font-weight:600; }
          .day .badge { position:absolute; right:6px; bottom:6px; font-size:11px; padding:2px 6px; border-radius:999px; border:1px solid #e5e7eb; background:#f9fafb; color:#334155; }
          .day .badge.soldout { background:#fee2e2; color:#b91c1c; border-color:#fecaca; }
          .day .badge.left { background:#ecfeff; color:#065f46; border-color:#a7f3d0; }
          .day.available { cursor:pointer; }
          .day.available:hover { box-shadow: 0 4px 12px rgba(0,0,0,.08); transform: translateY(-1px); }
          .day.closed { background:#fee2e2; color:#991b1b; border-color:#fca5a5; font-weight:600; }
          .day.weekend { background:#f9fafb; color:#9ca3af; }
          .day.today { outline:2px solid #6366f1; outline-offset:-2px; }
          /* Availability intensity */
          .day.level-3 { box-shadow: inset 0 0 0 2px #d1fae5; }
          .day.level-2 { box-shadow: inset 0 0 0 2px #fef3c7; }
          .day.level-1 { box-shadow: inset 0 0 0 2px #fee2e2; }
          .cal-legend { margin-top:8px; }
          .legend { display:inline-block; font-size:12px; padding:4px 8px; border-radius:999px; margin-right:6px; border:1px solid #e5e7eb; }
          .legend.available { background:#ecfeff; color:#0e7490; }
          .legend.closed { background:#fee2e2; color:#b91c1c; }
          .legend.weekend { background:#f3f4f6; color:#374151; }
          .legend.soldout { background:#fef3c7; color:#b45309; }

          /* Panel (mobile bottom sheet / desktop side panel) */
          .panel-overlay { position:fixed; inset:0; background:rgba(0,0,0,.4); z-index:40; opacity:0; transition:opacity .2s ease; }
          .panel-overlay.show { opacity:1; }
          .resv-panel { position:fixed; z-index:50; background:#fff; box-shadow:0 10px 30px rgba(0,0,0,.18); border-radius:16px 16px 0 0; width:100%; max-height:85vh; left:0; right:0; bottom:0; transform:translateY(100%); transition:transform .25s ease; display:flex; flex-direction:column; }
          @media (min-width: 1024px){
            .resv-panel { width:420px; max-width:90vw; right:24px; left:auto; top:24px; bottom:24px; border-radius:16px; transform:translateX(110%); }
            .resv-panel.open { transform:translateX(0);    z-index: 99999; }
          }
          .resv-panel.open { transform:translateY(0); }
          .panel-header { display:flex; align-items:center; justify-content:space-between; padding:14px 16px; border-bottom:1px solid #eef0f3; }
          .panel-title { display:flex; flex-direction:column; }
          .panel-date { font-weight:700; font-size:16px; }
          .panel-sub { color:#64748b; font-size:12px; }
          .panel-close { background:transparent; border:0; font-size:18px; line-height:1; cursor:pointer; color:#334155; }
          .panel-body { padding:12px 16px 16px; overflow:auto; }

          /* Slots */
          .slot-list { display:grid; gap:10px; }
          .slot { border:1px solid #e5e7eb; border-radius:12px; padding:10px; display:flex; align-items:center; justify-content:space-between; }
          .slot .meta { font-size:14px; color:#334155; }
          .slot .time { font-weight:700; margin-right:10px; }
          .slot .cap { font-size:12px; color:#64748b; }
          .slot button { padding:8px 12px; border-radius:8px; border:1px solid #e5e7eb; background:#f9fafb; cursor:pointer; }
          .slot button[disabled] { opacity:.5; cursor:not-allowed; }

          /* Booking form */
          .booking-form { margin-top:16px; }
          .form-title { font-size:16px; font-weight:700; margin-bottom:10px; }
          .form-row { display:flex; gap:10px; align-items:center; margin-bottom:10px; padding: 0rem 1rem;}
          .form-row label { width:120px; font-size:14px; color:#334155; }
          .form-row input { flex:1; border:1px solid #e5e7eb; border-radius:10px; padding:10px 12px; }
          .form-actions { display:flex; justify-content:center; margin-top:10px; }
          .form-grid-2 { display:grid; grid-template-columns: 1fr; gap:10px; }
          @media (min-width: 520px){ .form-grid-2 { grid-template-columns: 1fr 1fr; } }
          .btn-primary { background:#4f46e5; color:#fff; border:0; padding:10px 14px; border-radius:10px; cursor:pointer; }
        </style>

        <script>
          (function(){
            // Toast UI
            function showToast(message, type='info'){
              let wrap = document.getElementById('toastWrap');
              if (!wrap){ wrap = document.createElement('div'); wrap.id='toastWrap'; wrap.className='fixed top-4 right-4 z-50 space-y-2'; document.body.appendChild(wrap); }
              const el = document.createElement('div');
              const clsMap = { info:'bg-slate-800 text-white', success:'bg-emerald-600 text-white', warn:'bg-amber-600 text-white', error:'bg-red-600 text-white' };
              el.className = 'px-4 py-2 rounded shadow ' + (clsMap[type]||clsMap.info);
              el.textContent = message;
              wrap.appendChild(el);
              setTimeout(()=>{ el.style.opacity='0'; el.style.transition='opacity .3s'; setTimeout(()=> el.remove(), 300); }, 2500);
            }
            const pad = (n)=>String(n).padStart(2,'0');
            const state = { y:(new Date()).getFullYear(), m:(new Date()).getMonth()+1, selected:null, weekly:{}, holidays:new Set(), overview:{}, overviewCache:{}, slots:{}, timeslotsList:[], slotSelected:null, slotLeft:0, allowWeekend:false, pricing:{ price_child:1000, price_teen:1500, price_adult:2000 }, pricingBase:[] };

            const calTitle = document.getElementById('calTitle');
            const calGrid = document.getElementById('calGrid');
            const panelOverlay = document.getElementById('panelOverlay');
            const resvPanel = document.getElementById('resvPanel');
            const panelClose = document.getElementById('panelClose');
            const panelDate = document.getElementById('panelDate');
            const slotList = document.getElementById('slotList');
            const toggleWeekend = document.getElementById('toggleWeekend');
            const bookingForm = document.getElementById('bookingForm');
            const bkPeople = document.getElementById('bk_people');
            const bkFree = document.getElementById('bk_free');
            const bkPeopleHelp = document.getElementById('bk_people_help');
            const slotInfoRow = document.getElementById('slotInfoRow');
            const slotInfoText = document.getElementById('slotInfoText');
            const amountPreview = document.getElementById('amountPreview');
            const pricingInputsContainer = document.getElementById('pricingInputsContainer');
            const feeInfoText = document.getElementById('feeInfoText');
            const minPeopleWarning = document.getElementById('minPeopleWarning');
            let pricingInputs = {}; // 동적 입력 필드 참조

            // Exemption modal controls
            const exemptOverlay = document.getElementById('exemptOverlay');
            const exemptModal = document.getElementById('exemptModal');
            const btnOpenExempt = document.getElementById('btnOpenExempt');
            const exemptClose = document.getElementById('exemptClose');
            function openExempt(){ if(exemptOverlay&&exemptModal){ exemptOverlay.hidden=false; exemptModal.hidden=false; requestAnimationFrame(()=>{ exemptOverlay.classList.add('is-open'); exemptModal.classList.add('is-open'); }); } }
            function closeExempt(){ if(exemptOverlay&&exemptModal){ exemptOverlay.classList.remove('is-open'); exemptModal.classList.remove('is-open'); setTimeout(()=>{ if(exemptOverlay) exemptOverlay.hidden=true; if(exemptModal) exemptModal.hidden=true; }, 180); } }
            if (btnOpenExempt) btnOpenExempt.addEventListener('click', openExempt);
            if (exemptOverlay) exemptOverlay.addEventListener('click', closeExempt);
            if (exemptClose) exemptClose.addEventListener('click', closeExempt);

            function titleText(){ return `${state.y}년 ${state.m}월`; }

            async function loadWeekly(){
              // 주간휴무는 사용하지 않음 (휴일관리만 사용)
              state.weekly = {};
            }

            async function loadHolidays(y,m){
              try{
                // group_reservation_holidays 테이블에서 직접 휴일 조회
                const r = await fetch(`<?php echo url('/admin/api/reservation/holidays/get.php'); ?>?year=${y}`, { credentials:'same-origin' });
                const j = await r.json();
                const set = new Set(j.defaults || []);
                state.holidays = set;
              }catch(e){ state.holidays = new Set(); }
            }

            function isWeekend(y,m,d){ const wd = new Date(y,m-1,d).getDay(); return wd===0 || wd===6; }
            function isWeeklyClosed(y,m,d){ return false; }
            function isHoliday(y,m,d){ return state.holidays.has(`${y}-${pad(m)}-${pad(d)}`); }

            function renderCalendar(){
              calTitle.textContent = titleText();
              calGrid.innerHTML = '';
              const first = new Date(state.y, state.m-1, 1);
              const days = new Date(state.y, state.m, 0).getDate();
              const now = new Date();
              const todayY = now.getFullYear();
              const todayM = now.getMonth() + 1;
              const todayD = now.getDate();
              const todayStart = new Date(now.getFullYear(), now.getMonth(), now.getDate());
              for(let i=0;i<first.getDay();i++){ calGrid.appendChild(document.createElement('div')); }
              for(let d=1; d<=days; d++){
                const cell = document.createElement('button'); cell.type='button'; cell.className='day';
                if (state.y===todayY && state.m===todayM && d===todayD) cell.classList.add('today');
                const weekend = isWeekend(state.y,state.m,d);
                const cellDate = new Date(state.y, state.m-1, d);
                const past = cellDate < todayStart;
                // group_reservation_holidays 테이블에 등록된 날짜만 휴일 처리
                const isHol = isHoliday(state.y,state.m,d);
                const closed = isHol || past;
                // 주말은 영업일로 처리 (weekend 클래스는 스타일링용)
                if (weekend) cell.classList.add('weekend');
                if (closed) { 
                  cell.classList.add('closed'); 
                  cell.disabled = true; 
                }
                else { 
                  cell.classList.add('available'); 
                  cell.addEventListener('click', ()=> selectDate(state.y, state.m, d)); 
                }
                const num = document.createElement('div'); num.className='num'; num.textContent = d; cell.appendChild(num);
                
                // 휴일 표시
                if (isHol) {
                  const closedLabel = document.createElement('div');
                  closedLabel.style.cssText = 'font-size:11px; margin-top:4px; font-weight:600;';
                  closedLabel.textContent = '휴무';
                  cell.appendChild(closedLabel);
                }
                
                // badge: show monthly overview
                const key = `${state.y}-${String(state.m).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
                const ov = state.overview[key];
                if (!closed && ov && ov.operating_slots>0){
                  const b = document.createElement('span'); b.className = 'badge';
                  if (ov.all_sold_out){ b.classList.add('soldout'); b.textContent = '마감'; }
                  else { b.classList.add('left'); b.textContent = `잔여 ${ov.total_left}`; }
                  b.title = `운영 ${ov.operating_slots}개 / 잔여 ${ov.total_left}명`;
                  cell.appendChild(b);
                  // Color level by left ratio
                  const totalCap = ov.total_capacity || 0;
                  const left = ov.total_left || 0;
                  if (totalCap > 0 && left > 0){
                    const ratio = left / totalCap;
                    if (ratio >= 0.5) cell.classList.add('level-3');
                    else if (ratio >= 0.2) cell.classList.add('level-2');
                    else cell.classList.add('level-1');
                  } else if (totalCap > 0 && left === 0){
                    cell.classList.add('level-1');
                  }
                }
                calGrid.appendChild(cell);
              }
            }

            async function selectDate(y,m,d){
              state.selected = `${y}-${pad(m)}-${pad(d)}`;
              panelDate.textContent = state.selected;
              await loadTimeslots(state.selected);
              renderSlots();
              openPanel();
            }

            async function loadTimeslots(dateStr){
              try {
                const r = await fetch(`<?php echo url('/admin/api/reservation/timeslots_get.php'); ?>?date=${dateStr}`, { credentials:'same-origin' });
                const j = await r.json();
                state.slots = j.timeslots || {};
                state.timeslotsList = Array.isArray(j.timeslots_list) ? j.timeslots_list : [];
                if (j.pricing) { state.pricing = j.pricing; }
                if (j.pricing_base && Array.isArray(j.pricing_base)) { 
                  state.pricingBase = j.pricing_base; 
                  renderPricingInputs();
                  updateFeeInfo();
                }
                updateAmountPreview();
              }catch(e){ state.slots = {}; state.timeslotsList = []; }
            }

            function renderSlots(){
              slotList.innerHTML = '';
              state.slotSelected = null; bookingForm.hidden = true;

              const isWinterSeason = (dateStr)=>{
                if (!dateStr || !/^\d{4}-\d{2}-\d{2}$/.test(String(dateStr))) return false;
                const m = parseInt(String(dateStr).slice(5,7), 10);
                return (m === 11 || m === 12 || m === 1 || m === 2);
              };
              const isDisabledWinterSlot = (slotCode, startTime, endTime)=>{
                const code = (slotCode != null) ? String(slotCode).trim() : '';
                if (code === '16-17') return true;
                const st = (startTime != null) ? String(startTime).trim() : '';
                const et = (endTime != null) ? String(endTime).trim() : '';
                return (st.startsWith('16:') && et.startsWith('17:'));
              };
              const winter = isWinterSeason(state.selected);

              const list = Array.isArray(state.timeslotsList) && state.timeslotsList.length>0 ? state.timeslotsList : null;

              if (list){
                // Dedupe by slot_code (legacy DB may contain duplicated rows). Prefer rows having start_time/end_time.
                const picked = {};
                const order = [];
                list.forEach(item=>{
                  const code = (item && item.slot_code) ? String(item.slot_code).trim() : '';
                  if (!code) return;
                  if (winter && isDisabledWinterSlot(code, item.start_time, item.end_time)) return;
                  const hasTime = !!(item.start_time && item.end_time);
                  if (!picked[code]) { picked[code] = item; order.push(code); return; }
                  const prev = picked[code];
                  const prevHasTime = !!(prev.start_time && prev.end_time);
                  if (prevHasTime && !hasTime) return;
                  if (!prevHasTime && hasTime) { picked[code] = item; return; }
                  const cap = parseInt(item.capacity||0,10);
                  const prevCap = parseInt(prev.capacity||0,10);
                  if (cap > prevCap) { picked[code] = item; }
                });

                order.forEach(code=>{
                  const item = picked[code];
                  const capNum = parseInt(item.capacity||0,10);
                  const resNum = parseInt(item.reserved_count||0,10);
                  const left = Math.max(0, capNum - resNum);
                  const label = item.slot_label && item.slot_label.trim() ? item.slot_label : null;
                  const timeLabel = (item.start_time && item.end_time) ? `${item.start_time} ~ ${item.end_time}` : (item.slot_code||'');

                  const el = document.createElement('div'); el.className='slot';
                  const meta = document.createElement('div'); meta.className='meta';
                  const time = document.createElement('span'); time.className='time'; time.textContent = label ? `${timeLabel} (${label})` : timeLabel;
                  const cap = document.createElement('span'); cap.className='cap'; cap.textContent = `정원 ${capNum} / 잔여 ${left}`;
                  meta.appendChild(time); meta.appendChild(document.createTextNode(' ')); meta.appendChild(cap);
                  if (item.note){ const note = document.createElement('span'); note.className='note'; note.textContent = ' · '+item.note; meta.appendChild(note); }
                  el.appendChild(meta);
                  const btn = document.createElement('button');
                  btn.textContent = (left>0 && capNum>0) ? '선택' : (capNum>0 ? '마감' : '미운영');
                  btn.disabled = !(left>0 && capNum>0);
                  btn.addEventListener('click', ()=>{
                    state.slotSelected = item.slot_code;
                    state.slotLeft = left;
                    bookingForm.hidden = false;
                    // 선택 회차 정보/잔여 표시 및 입력 제한
                    slotInfoRow.hidden = false;
                    slotInfoText.textContent = `${timeLabel}${label?` (${label})`:''} · 정원 ${capNum} / 잔여 ${left}`;
                    bkPeople.max = String(Math.max(1,left));
                    if (bkFree) bkFree.max = String(Math.max(0,left));
                    if (parseInt(bkPeople.value||'0',10) > left) bkPeople.value = String(Math.max(1,left));
                    bkPeopleHelp.textContent = `잔여 인원: ${left}`;
                    syncSplitFromTotal();
                    updateAmountPreview();
                  });
                  el.appendChild(btn);
                  slotList.appendChild(el);
                });
                return;
              }

              // Fallback to legacy 4 fixed slots
              const order = winter ? ['09-10','10-11','11-12','12-13','13-14','14-15','15-16'] : ['09-10','10-11','11-12','12-13','13-14','14-15','15-16','16-17'];
              order.forEach(code=>{
                const s = state.slots[code] || { capacity:0, reserved_count:0, note:null };
                const left = Math.max(0, (s.capacity||0) - (s.reserved_count||0));
                const el = document.createElement('div'); el.className='slot';
                const meta = document.createElement('div'); meta.className='meta';
                const time = document.createElement('span'); time.className='time';
                const sp = String(code||'').split('-');
                const stH = (sp[0]||'').padStart(2,'0');
                const etH = (sp[1]||'').padStart(2,'0');
                time.textContent = (stH && etH) ? `${stH}:00 ~ ${etH}:00` : String(code||'');
                const cap = document.createElement('span'); cap.className='cap'; cap.textContent = `정원 ${s.capacity||0} / 잔여 ${left}`;
                meta.appendChild(time); meta.appendChild(document.createTextNode(' ')); meta.appendChild(cap);
                if (s.note){ const note = document.createElement('span'); note.className='note'; note.textContent = ' · '+s.note; meta.appendChild(note); }
                el.appendChild(meta);
                const btn = document.createElement('button');
                btn.textContent = (left>0 && s.capacity>0) ? '선택' : (s.capacity>0 ? '마감' : '미운영');
                btn.disabled = !(left>0 && s.capacity>0);
                btn.addEventListener('click', ()=>{
                  state.slotSelected = code;
                  state.slotLeft = left;
                  bookingForm.hidden = false;
                  slotInfoRow.hidden = false;
                  slotInfoText.textContent = `${time.textContent} · 정원 ${s.capacity||0} / 잔여 ${left}`;
                  bkPeople.max = String(Math.max(1,left));
                  if (bkFree) bkFree.max = String(Math.max(0,left));
                  if (parseInt(bkPeople.value||'0',10) > left) bkPeople.value = String(Math.max(1,left));
                  bkPeopleHelp.textContent = `잔여 인원: ${left}`;
                  syncSplitFromTotal();
                  updateAmountPreview();
                });
                el.appendChild(btn);
                slotList.appendChild(el);
              });
            }

            function openPanel(){ panelOverlay.hidden=false; panelOverlay.classList.add('show'); resvPanel.classList.add('open'); resvPanel.setAttribute('aria-hidden','false'); }
            function closePanel(){ resvPanel.classList.remove('open'); resvPanel.setAttribute('aria-hidden','true'); panelOverlay.classList.remove('show'); setTimeout(()=>{ panelOverlay.hidden=true; }, 200); }
            panelOverlay.addEventListener('click', closePanel);
            panelClose.addEventListener('click', closePanel);

            // 인원 입력 검증 및 안내
            bkPeople.addEventListener('input', ()=>{
              const v = parseInt(bkPeople.value||'0',10);
              const max = Math.max(1, parseInt(bkPeople.max||'1',10));
              if (v < 1) bkPeople.value = '1';
              if (v > max) bkPeople.value = String(max);
              syncSplitFromTotal();
              updateAmountPreview();
            });

            if (bkFree) bkFree.addEventListener('input', ()=>{
              clampNonNegative(bkFree);
              // 무료 인원이 총 인원을 초과하지 않도록
              const total = parseInt(bkPeople.value||'1',10);
              let free = parseInt(bkFree.value||'0',10);
              if (free > total) { free = total; bkFree.value = String(free); }
              // 정원 초과 방지
              const max = Math.max(0, parseInt(bkPeople.max||'0',10));
              if (free > max) { free = max; bkFree.value = String(free); }
              syncTotalFromSplit();
              updateAmountPreview();
            });

            function renderPricingInputs(){
              console.log('renderPricingInputs called');
              if (!pricingInputsContainer) {
                console.error('pricingInputsContainer not found');
                return;
              }
              console.log('Rendering pricing inputs for:', state.pricingBase);
              pricingInputsContainer.innerHTML = '';
              pricingInputs = {};
              state.pricingBase.forEach(item => {
                console.log('Creating input for:', item);
                const row = document.createElement('div');
                row.className = 'form-row';
                const label = document.createElement('label');
                label.setAttribute('for', `bk_pricing_${item.id}`);
                label.textContent = item.label;
                const input = document.createElement('input');
                input.type = 'number';
                input.id = `bk_pricing_${item.id}`;
                input.min = '0';
                input.value = '0';
                input.dataset.pricingId = item.id;
                input.dataset.amount = item.amount;
                input.dataset.code = item.code || '';
                row.appendChild(label);
                row.appendChild(input);
                pricingInputsContainer.appendChild(row);
                pricingInputs[item.id] = input;
                input.addEventListener('input', ()=>{ clampNonNegative(input); syncTotalFromSplit(); updateAmountPreview(); });
              });
              console.log('Pricing inputs rendered:', Object.keys(pricingInputs).length);
            }
            
            function updateFeeInfo(){
              if (!feeInfoText) return;
              if (state.pricingBase.length === 0) {
                feeInfoText.textContent = '이용금액 정보를 불러올 수 없습니다.';
                return;
              }
              const parts = state.pricingBase.map(item => {
                return `${item.label} <span style="font-weight:600;">${parseInt(item.amount).toLocaleString()}원</span>`;
              });
              feeInfoText.innerHTML = '이용금액: ' + parts.join(' · ');
            }
            
            function clampNonNegative(el){ const v = parseInt(el.value||'0',10); if (isNaN(v) || v<0) el.value = '0'; }
            function syncTotalFromSplit(){
              let sum = 0;
              Object.values(pricingInputs).forEach(input => {
                clampNonNegative(input);
                sum += parseInt(input.value||'0',10);
              });
              let free = bkFree ? parseInt(bkFree.value||'0',10) : 0;
              if (isNaN(free) || free < 0) free = 0;
              let total = sum + free;
              const max = Math.max(1, parseInt(bkPeople.max||'1',10));
              if (total > max) {
                // 1) 유료 인원부터 줄여 맞춤
                let over = total - max;
                const inputs = Object.values(pricingInputs);
                for (let i = inputs.length - 1; i >= 0 && over > 0; i--) {
                  const it = inputs[i];
                  const cur = parseInt(it.value||'0',10);
                  const dec = Math.min(cur, over);
                  if (dec > 0) { it.value = String(cur - dec); over -= dec; }
                }
                // 2) 그래도 초과면 무료 인원도 줄임
                if (over > 0 && bkFree) {
                  const curF = parseInt(bkFree.value||'0',10);
                  const decF = Math.min(curF, over);
                  bkFree.value = String(Math.max(0, curF - decF));
                }
                // 재계산
                sum = 0;
                Object.values(pricingInputs).forEach(input => { sum += parseInt(input.value||'0',10); });
                free = bkFree ? parseInt(bkFree.value||'0',10) : 0;
                total = sum + free;
              }
              bkPeople.value = String(Math.max(1,total));
              if (bkFree) bkFree.max = String(Math.max(0, parseInt(bkPeople.max||'0',10)));
            }
            function syncSplitFromTotal(){
              let total = parseInt(bkPeople.value||'1',10);
              if (isNaN(total) || total < 1) total = 1;
              let free = bkFree ? parseInt(bkFree.value||'0',10) : 0;
              if (isNaN(free) || free < 0) free = 0;
              // 무료 인원은 총 인원을 초과할 수 없음
              if (bkFree && free > total) { free = total; bkFree.value = String(free); }

              const inputs = Object.values(pricingInputs);
              let paidTarget = Math.max(0, total - free);
              let sumPaid = 0;
              inputs.forEach(input => { sumPaid += parseInt(input.value||'0',10); });
              if (sumPaid !== paidTarget && inputs.length > 0){
                // 마지막 입력 필드를 유료 합계에 맞추어 조정
                const lastInput = inputs[inputs.length - 1];
                const otherSum = sumPaid - parseInt(lastInput.value||'0',10);
                lastInput.value = String(Math.max(0, paidTarget - otherSum));
              }
            }

            function updateAmountPreview(){
              let total = 0;
              const details = [];
              state.pricingBase.forEach(item => {
                const input = pricingInputs[item.id];
                if (input) {
                  const count = parseInt(input.value||'0',10);
                  const amount = parseInt(item.amount||'0',10);
                  total += count * amount;
                  details.push(`${item.label} ${amount.toLocaleString()}`);
                }
              });
              if (details.length > 0) {
                amountPreview.textContent = `${total.toLocaleString()} 원`;
              } else {
                amountPreview.textContent = '-';
              }
              // 20명 미만 경고 표시
              const totalPeople = parseInt(bkPeople.value||'0',10);
              if (minPeopleWarning) {
                minPeopleWarning.style.display = (totalPeople > 0 && totalPeople < 20) ? 'flex' : 'none';
              }
            }

            // Submit booking
            bookingForm.addEventListener('submit', async function(e){
              e.preventDefault();
              if (!state.selected || !state.slotSelected){ alert('날짜와 회차를 먼저 선택하세요.'); return; }
              const name = document.getElementById('bk_name').value.trim();
              const phone = document.getElementById('bk_phone').value.trim();
              const tel = document.getElementById('bk_tel').value.trim();
              const group = document.getElementById('bk_group').value.trim();
              const people = parseInt(document.getElementById('bk_people').value||'0',10);
              const free = parseInt((bkFree ? bkFree.value : '0')||'0',10);
              const attachInput = document.getElementById('bk_attach');
              const attach = (attachInput && attachInput.files && attachInput.files[0]) ? attachInput.files[0] : null;
              if (!name || !phone || people<=0){ alert('이름/휴대폰/인원은 필수입니다.'); return; }
              // 20명 미만 체크
              if (people < 20){ alert('단체 예약은 20명 이상만 가능합니다.'); return; }
              // 잔여 인원 체크
              if (state.slotLeft && people > state.slotLeft){ alert(`예약 가능 인원(${state.slotLeft}명)을 초과했습니다.`); return; }
              const fd = new FormData();
              fd.append('reserved_date', state.selected);
              fd.append('slot_code', state.slotSelected);
              fd.append('name', name);
              fd.append('phone', phone);
              if (tel) fd.append('tel', tel);
              if (group) fd.append('group_name', group);
              fd.append('people_count', String(people));
              fd.append('free_count', String(Math.max(0, isNaN(free)?0:free)));
              // 인원 구성(동적 요금 항목) 전송
              try {
                const breakdown = [];
                state.pricingBase.forEach(item => {
                  const input = pricingInputs[item.id];
                  if (!input) return;
                  const count = parseInt(input.value||'0',10);
                  if (!count || count <= 0) return;
                  breakdown.push({
                    id: parseInt(item.id,10) || 0,
                    code: item.code || '',
                    count: count
                  });
                });
                fd.append('pricing_breakdown', JSON.stringify(breakdown));
              } catch(e) {}
              // 동적 인원 수 전송
              state.pricingBase.forEach(item => {
                const input = pricingInputs[item.id];
                if (input) {
                  const count = parseInt(input.value||'0',10);
                  if (item.code === 'child') fd.append('child_count', String(count));
                  else if (item.code === 'teen') fd.append('teen_count', String(count));
                  else if (item.code === 'adult') fd.append('adult_count', String(count));
                }
              });
              let vChild = 0; let vCitizen = 0; let vGeneral = 0; let vMulti = 0; let vFresh = 0;
              state.pricingBase.forEach(item => {
                const input = pricingInputs[item.id];
                if (!input) return;
                const count = parseInt(input.value||'0',10);
                if (String(item.id) === '1') { vChild = count; return; }
                if (String(item.id) === '2') { vFresh = count; return; }
                if (String(item.id) === '3') { vGeneral = count; return; }
                if (String(item.id) === '4') { vCitizen = count; return; }
                if (String(item.id) === '5') { vMulti = count; return; }
              });
              fd.append('kakao_res_name', name);
              fd.append('kakao_res_date', state.selected);
              fd.append('kakao_res_nums', String(Math.max(0, people - 1)));
              fd.append('kakao_res_phone', phone);
              fd.append('kakao_child_num', String(vChild));
              fd.append('kakao_citizen_num', String(vCitizen));
              fd.append('kakao_general_num', String(vGeneral));
              fd.append('kakao_mulitcitizen_num', String(vMulti));
              fd.append('kakao_fresh_num', String(vFresh));
              if (attach) fd.append('attachment', attach);
              try{
                const r = await fetch('<?php echo url('/admin/api/reservation/create.php'); ?>', { method:'POST', body: fd, credentials:'same-origin' });
                const j = await r.json();
                if (j && j.success){
                  alert(`예약이 접수되었습니다. (번호: ${j.id||''})`);
                  showToast(`예약이 접수되었습니다. (번호: ${j.id||''})`, 'success');
                  await loadTimeslots(state.selected); renderSlots();
                } else {
                  alert(j && j.message ? j.message : '예약 실패');
                  showToast(j && j.message ? j.message : '예약 실패', 'error');
                }
              }catch(err){ alert('서버 오류'); showToast('서버 오류', 'error'); }
            });

            async function loadMonthOverview(y,m){
              const key = `${y}-${m}`;
              if (state.overviewCache[key]) { state.overview = state.overviewCache[key]; return; }
              try{
                const r = await fetch(`<?php echo url('/admin/api/reservation/month_overview.php'); ?>?year=${y}&month=${m}`, { credentials:'same-origin' });
                const j = await r.json();
                state.overview = j.items || {};
                state.overviewCache[key] = state.overview;
              }catch(e){ state.overview = {}; }
            }

            async function prefetchAdjacentMonths(){
              const prev = new Date(state.y, state.m-2, 1); // m-1
              const next = new Date(state.y, state.m, 1);   // m+1
              const tasks = [
                (async ()=>{ try{ const r = await fetch(`<?php echo url('/admin/api/reservation/month_overview.php'); ?>?year=${prev.getFullYear()}&month=${prev.getMonth()+1}`, { credentials:'same-origin' }); const j = await r.json(); state.overviewCache[`${prev.getFullYear()}-${prev.getMonth()+1}`] = j.items||{}; }catch(e){} })(),
                (async ()=>{ try{ const r = await fetch(`<?php echo url('/admin/api/reservation/month_overview.php'); ?>?year=${next.getFullYear()}&month=${next.getMonth()+1}`, { credentials:'same-origin' }); const j = await r.json(); state.overviewCache[`${next.getFullYear()}-${next.getMonth()+1}`] = j.items||{}; }catch(e){} })()
              ];
              try { await Promise.all(tasks); } catch(e) {}
            }

            async function reload(){
              await loadWeekly();
              await Promise.all([
                loadHolidays(state.y, state.m),
                loadMonthOverview(state.y, state.m)
              ]);
              renderCalendar();
              prefetchAdjacentMonths();
            }
            document.getElementById('btnPrev').addEventListener('click', ()=>{ let m=state.m-1,y=state.y; if(m<1){ m=12; y--; } state.m=m; state.y=y; reload(); });
            document.getElementById('btnNext').addEventListener('click', ()=>{ let m=state.m+1,y=state.y; if(m>12){ m=1; y++; } state.m=m; state.y=y; reload(); });
            // weekend toggle init
            try {
              const stored = localStorage.getItem('resvAllowWeekend');
              state.allowWeekend = (stored === null) ? true : (stored === '1');
            } catch(e) { state.allowWeekend = true; }
            toggleWeekend.checked = !!state.allowWeekend;
            toggleWeekend.addEventListener('change', ()=>{ state.allowWeekend = toggleWeekend.checked; try{ localStorage.setItem('resvAllowWeekend', state.allowWeekend ? '1':'0'); }catch(e){}; renderCalendar(); });
            
            // 초기 요금 정보 로드
            async function loadInitialPricing(){
              try {
                const today = new Date();
                const dateStr = `${today.getFullYear()}-${pad(today.getMonth()+1)}-${pad(today.getDate())}`;
                console.log('Loading pricing for date:', dateStr);
                const r = await fetch(`<?php echo url('/admin/api/reservation/timeslots_get.php'); ?>?date=${dateStr}`, { credentials:'same-origin' });
                const j = await r.json();
                console.log('API Response:', j);
                if (j.pricing_base && Array.isArray(j.pricing_base)) { 
                  console.log('Pricing base data:', j.pricing_base);
                  state.pricingBase = j.pricing_base; 
                  renderPricingInputs();
                  updateFeeInfo();
                  updateAmountPreview();
                } else {
                  console.warn('No pricing_base in response or not an array');
                }
              }catch(e){ console.error('Failed to load initial pricing:', e); }
            }
            
            loadInitialPricing();
            reload();
          })();
        </script>
      </main>
    </div>
  </div>
</div>
  <?php
// 컨텐츠 버퍼 가져오기
$content = ob_get_clean();

// 레이아웃 포함 (공통 헤더/푸터 + $content)
include __DIR__ . '/../../layouts/layout.php';
?>
