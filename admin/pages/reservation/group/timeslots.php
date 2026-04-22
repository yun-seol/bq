<?php
$pageTitle = '단체예약 회차 관리';
$pageSubtitle = '회차관리';
require_once __DIR__ . '/../../../config/config.php';
include __DIR__ . '/../../../includes/header.php';
?>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
  <div class="lg:col-span-2 bg-white shadow rounded-lg p-6">
    <div class="flex items-start justify-between mb-6">
      <div>
        <h2 class="text-2xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
        <p class="text-sm text-gray-500">휴일 관리에서 지정한 날짜만 예약 불가로 처리합니다. 그 외 날짜는 예약 가능하도록 설정합니다.</p>
      </div>
      <div class="flex items-center gap-2">
        <a href="?page=reservation/group/status" class="px-3 py-2 border border-gray-300 rounded text-sm text-gray-700">상태보기</a>
        <a href="?page=reservation/group/holidays" class="px-3 py-2 border border-gray-300 rounded text-sm text-gray-700">휴일 설정</a>
      </div>
    </div>
    <div class="flex items-start justify-between mb-6">    
    <div class="mt-8">
      <h3 class="text-lg font-semibold mb-2">회차 템플릿(미래 재적용)</h3>
      <p class="text-sm text-gray-500 mb-3">아래 템플릿을 기준으로 지정일(또는 내일)부터 범위를 재생성합니다. 예약이 있는 날짜는 자동으로 건너뜁니다. 마지막일을 미설정하면 시작일 이후 모든 데이터를 재적용합니다.</p>
      

      <div class="mb-4">
        <label class="block text-sm font-medium text-gray-700 mb-1">날짜 선택</label>
        <input type="date" id="tsDate" class="border rounded px-3 py-2" /> <button id="btnImportFromDate" class="px-3 py-2 border rounded text-sm">현재 설정 불러오기</button>
        </div>      
      <div>
           
      
        <table class="min-w-full text-sm border" id="tplTable">
          <thead>
            <tr class="bg-gray-50">
              <th class="border px-2 py-1">시작</th>
              <th class="border px-2 py-1">종료</th>
              <th class="border px-2 py-1">라벨(선택)</th>
              <th class="border px-2 py-1">정원</th>
              <th class="border px-2 py-1 w-24">관리</th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>
        <div class="mt-2">
          <button id="btnAddRow" class="px-3 py-2 border rounded">행 추가</button>
          <button id="btnReseed" class="ml-2 px-3 py-2 bg-amber-600 text-white rounded hidden">미래 데이터 재생성</button>
        </div>
        <div id="rangeControls" class="flex items-center gap-2 mt-3 hidden">
        <label class="text-sm">적용 시작일</label>
        <input type="date" id="tplStartDate" class="border rounded px-2 py-1" />     
     
        <label class="text-sm">적용 마지막일</label>
        <input type="date" id="tplEndDate" class="border rounded px-2 py-1" />
        <label class="text-sm inline-flex items-center gap-1"><input type="checkbox" id="tplNoEnd" /> 마지막일 미설정(시작일 이후 전체)</label>

        <button id="btnApplyRange" class="ml-2 px-3 py-2 bg-blue-600 text-white rounded">적용하기</button>
      </div>
        
      </div>
    </div>
    </div>


    

    <div id="closedInfo" class="hidden p-3 mb-4 rounded bg-red-50 text-red-700 text-sm">해당 날짜는 휴일로 설정되어 회차를 운영할 수 없습니다.</div>
  </div>

  <div class="bg-white shadow rounded-lg p-6">
    <h3 class="text-lg font-semibold mb-3">요금 관리</h3>
    <p class="text-sm text-gray-500 mb-3">기본 요금을 DB 기반으로 관리합니다.</p>
    <div class="p-3 mb-3 bg-blue-50 border border-blue-200 rounded text-sm">
      <p class="text-blue-900 mb-1"><strong>라벨</strong>: 사용자에게 표시되는 이름 (필수) - 예: "어린이", "청소년·군인", "일반"</p>
      <p class="text-blue-900"><strong>코드</strong>: 시스템 내부 식별용 (선택) - <code>child</code>/<code>teen</code>/<code>adult</code> 코드는 레거시 시스템과 자동 동기화됩니다.</p>
    </div>
    <table class="min-w-full text-sm border" id="pricingBaseTable">
      <thead>
        <tr class="bg-gray-50">
          <th class="border px-2 py-1 w-16">사용</th>
          <th class="border px-2 py-1 w-40">코드(선택)</th>
          <th class="border px-2 py-1">라벨 (필수)</th>
          <th class="border px-2 py-1 w-32">금액</th>
          <th class="border px-2 py-1 w-24">정렬</th>
          <th class="border px-2 py-1 w-32">관리</th>
        </tr>
      </thead>
      <tbody id="pricingBaseTbody"></tbody>
    </table>
    <div class="mt-2 text-right">
      <button id="btnAddPricingBase" class="px-3 py-2 border rounded" type="button">기본요금 항목 추가</button>
    </div>
    <hr class="my-4" />
    <div class="text-sm text-gray-500">
      <p>대체휴무 규칙: 정기휴일이 월요일인 경우 월요일이 공휴일이면 <strong>화요일</strong> 대체휴무로 예약 불가 처리됩니다.</p>
    </div>
  </div>
  <!-- 추가 요금 항목 -->
  <div id="pricingItemsSection" class="bg-white shadow rounded-lg p-6 mt-6 hidden">
    <h3 class="text-lg font-semibold mb-3">추가 요금 항목</h3>
    <p class="text-sm text-gray-500 mb-3">기본 요금 외에 별도 항목을 관리합니다. (예: 단체가이드, 추가장비 등)</p>
    <table class="min-w-full text-sm border" id="pricingItemsTable">
      <thead>
        <tr class="bg-gray-50">
          <th class="border px-2 py-1 w-16">사용</th>
          <th class="border px-2 py-1">라벨</th>
          <th class="border px-2 py-1 w-32">금액</th>
          <th class="border px-2 py-1 w-24">정렬</th>
          <th class="border px-2 py-1 w-32">관리</th>
        </tr>
      </thead>
      <tbody id="pricingItemsTbody"></tbody>
    </table>
    <div class="mt-2 text-right">
      <button id="btnAddPricingItem" class="px-3 py-2 border rounded" type="button">항목 추가</button>
    </div>
  </div>
</div>

<script>
(async function(){
  // Ensure schema once
  try { await fetch('/admin/api/reservation/ensure_schema.php', { credentials:'same-origin' }); } catch(e){}

  const $ = (s)=>document.querySelector(s);
  const tsDate = $('#tsDate');
  const today = new Date().toISOString().slice(0,10);
  if (tsDate && !tsDate.value) tsDate.value = today;
  
  // Template controls
  const tplTableBody = document.querySelector('#tplTable tbody');
  const tplStartDate = document.getElementById('tplStartDate');
  const tplEndDate = document.getElementById('tplEndDate');
  const tplNoEnd = document.getElementById('tplNoEnd');
  const btnAddRow = document.getElementById('btnAddRow');
  const btnReseed = document.getElementById('btnReseed');
  const btnApplyRange = document.getElementById('btnApplyRange');
  const btnImportFromDate = document.getElementById('btnImportFromDate');

  // Toggle end-date input by no-end checkbox
  function updateEndDateState(){
    if (!tplEndDate || !tplNoEnd) return;
    const on = !!tplNoEnd.checked;
    tplEndDate.disabled = on;
    if (on) tplEndDate.value = '';
  }
  if (tplNoEnd){ tplNoEnd.addEventListener('change', updateEndDateState); }
  updateEndDateState();

  

  // Toast UI
  function showToast(message, type='info'){
    let wrap = document.getElementById('toastWrap');
    if (!wrap){
      wrap = document.createElement('div');
      wrap.id = 'toastWrap';
      wrap.className = 'fixed top-4 right-4 z-50 space-y-2';
      document.body.appendChild(wrap);
    }
    const el = document.createElement('div');
    const clsMap = {
      info: 'bg-slate-800 text-white',
      success: 'bg-emerald-600 text-white',
      warn: 'bg-amber-600 text-white',
      error: 'bg-red-600 text-white'
    };
    el.className = 'px-4 py-2 rounded shadow ' + (clsMap[type]||clsMap.info);
    el.textContent = message;
    wrap.appendChild(el);
    setTimeout(()=>{ el.style.opacity='0'; el.style.transition='opacity .3s'; setTimeout(()=> el.remove(), 300); }, 2500);
  }

  function setLoading(btn, loading, textIdle, textBusy){
    if (!btn) return;
    btn.disabled = !!loading;
    if (loading) { btn.dataset._oldText = btn.textContent; btn.textContent = textBusy || '처리중...'; }
    else { btn.textContent = textIdle || btn.dataset._oldText || btn.textContent; }
  }

  

  // Pricing load/save
  async function loadPricing(){
    const r = await fetch('/admin/api/reservation/pricing_get.php', { credentials:'same-origin' });
    const j = await r.json(); if (!j.success) return;
    $('#price_child').value = j.pricing.price_child;
    $('#price_teen').value = j.pricing.price_teen;
    $('#price_adult').value = j.pricing.price_adult;
  }
  async function savePricing(){
    const body = new URLSearchParams();
    body.set('price_child', $('#price_child').value);
    body.set('price_teen', $('#price_teen').value);
    body.set('price_adult', $('#price_adult').value);
    const r = await fetch('/admin/api/reservation/pricing_set.php', { method:'POST', body, credentials:'same-origin' });
    const j = await r.json();
    showToast(j.success ? '요금이 저장되었습니다' : (j.message||'요금 저장 실패'), j.success ? 'success' : 'error');
  }
  async function deletePricing(){
    if (!confirm('요금 정보를 삭제하시겠습니까?\n삭제 후에는 기본값으로 표시되며, 다시 저장하면 복원됩니다.')) return;
    const btn = document.getElementById('btnPriceDelete');
    setLoading(btn, true, '요금 삭제', '삭제중...');
    try {
      const r = await fetch('/admin/api/reservation/pricing_delete.php', { method:'POST', credentials:'same-origin' });
      const j = await r.json();
      if (j && j.success){
        showToast('요금을 삭제했습니다 (기본값으로 표시됩니다).', 'success');
        await loadPricing();
      } else {
        showToast(j.message||'요금 삭제 실패', 'error');
      }
    } catch(e){
      showToast('요금 삭제 중 오류가 발생했습니다.', 'error');
    } finally {
      setLoading(btn, false);
    }
  }
  // 기존 단일행 가격 UI는 DB 기반 테이블로 대체되었으므로 호출 생략

  // --- 기본 요금 항목 CRUD (pricing_base) ---
  const pbTbody = document.getElementById('pricingBaseTbody');
  const btnAddPricingBase = document.getElementById('btnAddPricingBase');

  function addPricingBaseRow(item){
    const it = item || { id:0, code:'', label:'', amount:0, sort_order:0, active:1 };
    const tr = document.createElement('tr');
    tr.dataset.id = it.id || 0;
    
    // 각 셀을 개별적으로 생성
    const tdActive = document.createElement('td');
    tdActive.className = 'border px-2 py-1 text-center';
    const chkActive = document.createElement('input');
    chkActive.type = 'checkbox';
    chkActive.className = 'pb-active';
    chkActive.checked = !!it.active;
    tdActive.appendChild(chkActive);
    
    const tdCode = document.createElement('td');
    tdCode.className = 'border px-2 py-1';
    const inpCode = document.createElement('input');
    inpCode.type = 'text';
    inpCode.className = 'pb-code w-full border rounded px-2 py-1';
    inpCode.value = it.code || '';
    inpCode.placeholder = '선택사항 (예: child)';
    tdCode.appendChild(inpCode);
    
    const tdLabel = document.createElement('td');
    tdLabel.className = 'border px-2 py-1';
    const inpLabel = document.createElement('input');
    inpLabel.type = 'text';
    inpLabel.className = 'pb-label w-full border rounded px-2 py-1 bg-yellow-50';
    inpLabel.value = it.label || '';
    inpLabel.placeholder = '필수입력 (예: 어린이)';
    inpLabel.required = true;
    tdLabel.appendChild(inpLabel);
    
    const tdAmount = document.createElement('td');
    tdAmount.className = 'border px-2 py-1';
    const inpAmount = document.createElement('input');
    inpAmount.type = 'number';
    inpAmount.className = 'pb-amount w-full border rounded px-2 py-1 text-right';
    inpAmount.min = '0';
    inpAmount.value = it.amount ?? 0;
    tdAmount.appendChild(inpAmount);
    
    const tdSort = document.createElement('td');
    tdSort.className = 'border px-2 py-1';
    const inpSort = document.createElement('input');
    inpSort.type = 'number';
    inpSort.className = 'pb-sort w-full border rounded px-2 py-1 text-right';
    inpSort.min = '0';
    inpSort.value = it.sort_order ?? 0;
    tdSort.appendChild(inpSort);
    
    const tdActions = document.createElement('td');
    tdActions.className = 'border px-2 py-1 text-center';
    const btnSave = document.createElement('button');
    btnSave.type = 'button';
    btnSave.className = 'px-2 py-1 text-xs bg-blue-600 text-white rounded hover:bg-blue-700 btn-pb-save';
    btnSave.textContent = '저장';
    const btnDel = document.createElement('button');
    btnDel.type = 'button';
    btnDel.className = 'ml-1 px-2 py-1 text-xs border rounded hover:bg-red-50 btn-pb-del';
    btnDel.textContent = '삭제';
    tdActions.appendChild(btnSave);
    tdActions.appendChild(btnDel);
    
    tr.appendChild(tdActive);
    tr.appendChild(tdCode);
    tr.appendChild(tdLabel);
    tr.appendChild(tdAmount);
    tr.appendChild(tdSort);
    tr.appendChild(tdActions);
    
    pbTbody.appendChild(tr);
  }

  async function loadPricingBase(){
    try {
      const r = await fetch('/admin/api/reservation/pricing_base_get.php', { credentials:'same-origin' });
      const j = await r.json();
      if (!j || !j.success){ showToast(j.message||'기본 요금 불러오기 실패', 'error'); return; }
      pbTbody.innerHTML = '';
      (j.items||[]).forEach(addPricingBaseRow);
      if ((j.items||[]).length === 0){
        ['child','teen','adult'].forEach((c,i)=> addPricingBaseRow({ id:0, code:c, label: (c==='child'?'어린이':(c==='teen'?'청소년·군인':'일반')), amount: (c==='child'?1000:(c==='teen'?1500:2000)), sort_order:i, active:1 }));
      }
    } catch(e){ showToast('기본 요금 불러오기 오류', 'error'); }
  }

  async function savePricingBase(tr){
    const id = parseInt(tr.dataset.id||'0',10) || 0;
    const code = tr.querySelector('.pb-code').value.trim() || null;
    const label = tr.querySelector('.pb-label').value.trim();
    const amount = parseInt(tr.querySelector('.pb-amount').value||'0',10);
    const sort_order = parseInt(tr.querySelector('.pb-sort').value||'0',10);
    const active = tr.querySelector('.pb-active').checked ? 1 : 0;
    if (!label){ showToast('라벨을 입력하세요.', 'warn'); return; }
    if (amount < 0){ showToast('금액은 0 이상이어야 합니다.', 'warn'); return; }
    try {
      const r = await fetch('/admin/api/reservation/pricing_base_save.php', {
        method:'POST', headers:{'Content-Type':'application/json'},
        body: JSON.stringify({ id, code, label, amount, sort_order, active }),
        credentials:'same-origin'
      });
      const j = await r.json();
      if (!j || !j.success){ showToast(j.message||'기본 요금 저장 실패', 'error'); return; }
      tr.dataset.id = j.item.id;
      tr.querySelector('.pb-code').value = j.item.code || '';
      tr.querySelector('.pb-label').value = j.item.label || '';
      tr.querySelector('.pb-amount').value = j.item.amount ?? 0;
      tr.querySelector('.pb-sort').value = j.item.sort_order ?? 0;
      tr.querySelector('.pb-active').checked = (parseInt(j.item.active||0,10) === 1);
      showToast('기본 요금을 저장했습니다.', 'success');
    } catch(e){ showToast('기본 요금 저장 중 오류', 'error'); }
  }

  async function deletePricingBase(tr){
    const id = parseInt(tr.dataset.id||'0',10) || 0;
    if (id <= 0){ tr.remove(); return; }
    if (!confirm('해당 기본 요금 항목을 삭제하시겠습니까?')) return;
    try {
      const r = await fetch('/admin/api/reservation/pricing_base_delete.php', {
        method:'POST', headers:{'Content-Type':'application/json'},
        body: JSON.stringify({ id }), credentials:'same-origin'
      });
      const j = await r.json();
      if (!j || !j.success){ showToast(j.message||'기본 요금 삭제 실패', 'error'); return; }
      tr.remove();
      showToast('기본 요금 항목을 삭제했습니다.', 'success');
    } catch(e){ showToast('기본 요금 삭제 중 오류', 'error'); }
  }

  if (btnAddPricingBase){ btnAddPricingBase.addEventListener('click', ()=> addPricingBaseRow()); }
  if (pbTbody){
    pbTbody.addEventListener('click', (e)=>{
      const t = e.target;
      if (t.classList.contains('btn-pb-save')){ savePricingBase(t.closest('tr')); }
      else if (t.classList.contains('btn-pb-del')){ deletePricingBase(t.closest('tr')); }
    });
  }

  await loadPricingBase();

  // --- 추가 요금 항목 CRUD ---
  const piTbody = document.getElementById('pricingItemsTbody');
  const btnAddPricingItem = document.getElementById('btnAddPricingItem');
  const pricingItemsSection = document.getElementById('pricingItemsSection');

  function addPricingItemRow(item){
    const it = item || { id:0, label:'', amount:0, sort_order:0, active:1 };
    const tr = document.createElement('tr');
    tr.dataset.id = it.id || 0;
    tr.innerHTML = `
      <td class="border px-2 py-1 text-center"><input type="checkbox" class="pi-active" ${it.active? 'checked':''} /></td>
      <td class="border px-2 py-1"><input type="text" class="pi-label w-full border rounded px-2 py-1" value="${it.label? String(it.label).replace(/"/g,'&quot;') : ''}" placeholder="예: 가이드비" /></td>
      <td class="border px-2 py-1"><input type="number" class="pi-amount w-full border rounded px-2 py-1 text-right" min="0" value="${it.amount??0}" /></td>
      <td class="border px-2 py-1"><input type="number" class="pi-sort w-full border rounded px-2 py-1 text-right" min="0" value="${it.sort_order??0}" /></td>
      <td class="border px-2 py-1 text-center">
        <button type="button" class="px-2 py-1 text-xs border rounded btn-pi-save">저장</button>
        <button type="button" class="ml-1 px-2 py-1 text-xs border rounded btn-pi-del">삭제</button>
      </td>`;
    piTbody.appendChild(tr);
  }

  async function loadPricingItems(){
    try {
      const r = await fetch('/admin/api/reservation/pricing_items_get.php', { credentials:'same-origin' });
      const j = await r.json();
      if (!j || !j.success){ showToast(j.message||'요금 항목 불러오기 실패', 'error'); return; }
      piTbody.innerHTML = '';
      (j.items||[]).forEach(addPricingItemRow);
    } catch(e){ showToast('요금 항목 불러오기 오류', 'error'); }
  }

  async function savePricingItem(tr){
    const id = parseInt(tr.dataset.id||'0',10) || 0;
    const label = tr.querySelector('.pi-label').value.trim();
    const amount = parseInt(tr.querySelector('.pi-amount').value||'0',10);
    const sort_order = parseInt(tr.querySelector('.pi-sort').value||'0',10);
    const active = tr.querySelector('.pi-active').checked ? 1 : 0;
    if (!label){ showToast('라벨을 입력하세요.', 'warn'); return; }
    if (amount < 0){ showToast('금액은 0 이상이어야 합니다.', 'warn'); return; }
    try {
      const r = await fetch('/admin/api/reservation/pricing_item_save.php', {
        method:'POST', headers:{'Content-Type':'application/json'},
        body: JSON.stringify({ id, label, amount, sort_order, active }),
        credentials:'same-origin'
      });
      const j = await r.json();
      if (!j || !j.success){ showToast(j.message||'항목 저장 실패', 'error'); return; }
      // Update row id and fields
      tr.dataset.id = j.item.id;
      tr.querySelector('.pi-label').value = j.item.label || '';
      tr.querySelector('.pi-amount').value = j.item.amount ?? 0;
      tr.querySelector('.pi-sort').value = j.item.sort_order ?? 0;
      tr.querySelector('.pi-active').checked = (parseInt(j.item.active||0,10) === 1);
      showToast('항목을 저장했습니다.', 'success');
    } catch(e){ showToast('항목 저장 중 오류', 'error'); }
  }

  async function deletePricingItem(tr){
    const id = parseInt(tr.dataset.id||'0',10) || 0;
    if (id <= 0){ tr.remove(); return; }
    if (!confirm('해당 항목을 삭제하시겠습니까?')) return;
    try {
      const r = await fetch('/admin/api/reservation/pricing_item_delete.php', {
        method:'POST', headers:{'Content-Type':'application/json'},
        body: JSON.stringify({ id }), credentials:'same-origin'
      });
      const j = await r.json();
      if (!j || !j.success){ showToast(j.message||'항목 삭제 실패', 'error'); return; }
      tr.remove();
      showToast('항목을 삭제했습니다.', 'success');
    } catch(e){ showToast('항목 삭제 중 오류', 'error'); }
  }

  if (btnAddPricingItem){ btnAddPricingItem.addEventListener('click', ()=> addPricingItemRow()); }
  if (piTbody){
    piTbody.addEventListener('click', (e)=>{
      const t = e.target;
      if (t.classList.contains('btn-pi-save')){ savePricingItem(t.closest('tr')); }
      else if (t.classList.contains('btn-pi-del')){ deletePricingItem(t.closest('tr')); }
    });
  }

  if (pricingItemsSection && !pricingItemsSection.classList.contains('hidden')) {
    await loadPricingItems();
  }
  

  // Template helpers
  function hhmm(v){
    if (!v) return '';
    const s = String(v);
    // Accept 'HH:MM' or 'HH:MM:SS' -> normalize to 'HH:MM'
    const m = s.match(/^(\d{1,2}):(\d{2})/);
    if (m) {
      const hh = m[1].padStart(2,'0');
      const mm = m[2];
      return `${hh}:${mm}`;
    }
    if (s.length >= 5) return s.slice(0,5);
    return '';
  }

  function isWinterSeason(dateStr){
    if (!dateStr || !/^\d{4}-\d{2}-\d{2}$/.test(dateStr)) return false;
    const m = parseInt(dateStr.slice(5,7), 10);
    return (m === 11 || m === 12 || m === 1 || m === 2);
  }

  function isDisabledWinterSlot(item){
    if (!item) return false;
    const code = (item.slot_code != null) ? String(item.slot_code).trim() : '';
    if (code === '16-17') return true;
    const st = hhmm(item.start_time);
    const et = hhmm(item.end_time);
    return (st === '16:00' && et === '17:00');
  }
  function addTplRow(data){
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td class="border px-2 py-1"><input type="time" class="w-full border rounded px-2 py-1" value="${hhmm(data?.start_time)}" /></td>
      <td class="border px-2 py-1"><input type="time" class="w-full border rounded px-2 py-1" value="${hhmm(data?.end_time)}" /></td>
      <td class="border px-2 py-1"><input type="text" class="w-full border rounded px-2 py-1" placeholder="예: 1회차" value="${data?.slot_label||''}" /></td>
      <td class="border px-2 py-1"><input type="number" class="w-full border rounded px-2 py-1 text-right" min="0" value="${data?.capacity??0}" /></td>
      <td class="border px-2 py-1 text-center">
        <button type="button" class="px-2 py-1 text-xs border rounded btn-del">삭제</button>
      </td>`;
    tr.querySelector('.btn-del').addEventListener('click', ()=>{ tr.remove(); });
    tplTableBody.appendChild(tr);
  }

  function getTplRows(){
    const rows = [];
    tplTableBody.querySelectorAll('tr').forEach(tr=>{
      const tds = tr.querySelectorAll('td');
      const st = tds[0].querySelector('input').value;
      const et = tds[1].querySelector('input').value;
      const lb = tds[2].querySelector('input').value;
      const cap = parseInt(tds[3].querySelector('input').value||'0',10);
      if (st && et) rows.push({ start_time: st, end_time: et, slot_label: lb, capacity: cap, slot_code: (st.slice(0,2)+'-'+et.slice(0,2)) });
    });
    return rows;
  }

  function revealRange(){
    const rc = document.getElementById('rangeControls');
    if (rc) rc.classList.remove('hidden');
    const sdEl = document.getElementById('tplStartDate');
    const edEl = document.getElementById('tplEndDate');
    if (sdEl && !sdEl.value){
      const sel = document.getElementById('tsDate')?.value;
      const tomorrow = new Date(Date.now()+86400000).toISOString().slice(0,10);
      sdEl.value = sel || tomorrow;
    }
    if (edEl && sdEl){ edEl.min = sdEl.value || ''; }
    updateReseedVisibility();
  }
  function revealReseed(){
    const br = document.getElementById('btnReseed');
    if (br) br.classList.remove('hidden');
  }

  function isRangeValid(){
    const sd = document.getElementById('tplStartDate')?.value || '';
    const ed = document.getElementById('tplEndDate')?.value || '';
    const noEnd = !!document.getElementById('tplNoEnd')?.checked;
    if (!sd) return false;
    if (noEnd) return true;
    if (!ed) return false;
    return ed >= sd;
  }
  function updateReseedVisibility(){
    const br = document.getElementById('btnReseed');
    if (!br) return;
    if (isRangeValid()) br.classList.remove('hidden');
    else br.classList.add('hidden');
  }
  function hideRangeAndReseed(){
    const rc = document.getElementById('rangeControls');
    const br = document.getElementById('btnReseed');
    if (rc) rc.classList.add('hidden');
    if (br) br.classList.add('hidden');
  }

  btnAddRow.addEventListener('click', ()=> { addTplRow({ start_time:'09:00', end_time:'10:00', slot_label:'1회차', capacity:200 }); revealRange(); updateReseedVisibility(); });

  async function loadSlots(){
    const d = tsDate.value || tplStartDate.value;
    if (!d){ showToast('날짜를 먼저 선택하세요(상단 날짜 또는 시작일).', 'warn'); return; }
    const r = await fetch(`/admin/api/reservation/timeslots_get.php?date=${d}`, { credentials:'same-origin' });
    const j = await r.json();
    if (!j || !j.success){ showToast((j && j.message) ? j.message : '회차 불러오기 실패', 'error'); return; }
    tplTableBody.innerHTML = '';
    const winter = isWinterSeason(d);
    const list = (j.timeslots_list||[]);
    (winter ? list.filter(it=>!isDisabledWinterSlot(it)) : list).forEach(item=> addTplRow(item));
    if ((j.timeslots_list||[]).length === 0){
      // fallback: 4개 기본행
      const base = ['09:00-10:00','10:00-11:00','11:00-12:00','12:00-13:00','13:00-14:00','14:00-15:00','15:00-16:00','16:00-17:00'];
      const arr = winter ? base.filter(h=>h!=='16:00-17:00') : base;
      arr.forEach((h,i)=>{ const [st,et]=h.split('-'); addTplRow({ start_time:st, end_time:et, slot_label:`${i+1}회차`, capacity:200 }); });
    }
    // After load, show range controls so '적용하기'가 보이도록 처리
    revealRange();
    updateReseedVisibility();
  }

  btnImportFromDate.addEventListener('click', loadSlots);
  if (tsDate) tsDate.addEventListener('change', loadSlots);
  // When user edits any timeslot input, reveal range; reseed shown only if range valid
  tplTableBody.addEventListener('input', ()=>{ revealRange(); updateReseedVisibility(); });
  if (tplStartDate) tplStartDate.addEventListener('change', updateReseedVisibility);
  if (tplEndDate) tplEndDate.addEventListener('change', updateReseedVisibility);
  if (tplNoEnd) tplNoEnd.addEventListener('change', updateReseedVisibility);

  btnReseed.addEventListener('click', async ()=>{
    const start_date = tplStartDate.value || '';
    const end_date = (tplNoEnd && tplNoEnd.checked) ? '' : (tplEndDate ? tplEndDate.value : '');
    const no_end = !!(tplNoEnd && tplNoEnd.checked);
    const tpl = getTplRows();
    if (tpl.length === 0){ showToast('템플릿 행을 추가하세요.', 'warn'); return; }
    // 템플릿 유효성 검사: 시간순/겹침/음수 방지
    const errs = [];
    const toMin = (t)=>{ const [hh,mm]=t.split(':'); return parseInt(hh,10)*60 + parseInt(mm||'0',10); };
    const sorted = [...tpl].sort((a,b)=> toMin(a.start_time)-toMin(b.start_time));
    for (let i=0;i<sorted.length;i++){
      const it = sorted[i];
      const st = toMin(it.start_time), et = toMin(it.end_time);
      if (!(st < et)) errs.push(`${it.start_time}~${it.end_time} 시간 범위 오류`);
      if ((it.capacity??0) < 0) errs.push(`${it.slot_label||it.slot_code||it.start_time} 정원 음수 불가`);
      if (i>0){ const prev = sorted[i-1]; if (toMin(prev.end_time) > st) errs.push(`${prev.start_time}~${prev.end_time}와 ${it.start_time}~${it.end_time} 겹침`); }
    }
    if (errs.length>0){ showToast('템플릿 오류: '+errs[0], 'error'); return; }
    const tomorrow = new Date(Date.now()+86400000).toISOString().slice(0,10);
    const rangeText = no_end ? `${start_date||tomorrow} 이후 모든 데이터` : (end_date ? `${start_date||tomorrow} ~ ${end_date}` : `${start_date||tomorrow} 부터 마지막 데이터`);
    if (!confirm(`${rangeText}를 재생성합니다. 진행하시겠습니까?`)) return;
    const payload = { start_date, end_date, no_end, slots_template: tpl };
    const r = await fetch('/admin/api/reservation/timeslots_reseed.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload), credentials:'same-origin' });
    const j = await r.json();
    if (j && j.success){ showToast(`재생성 완료 (일수:${j.processed_dates} · 삭제:${j.deleted_rows} · 추가:${j.inserted_rows})`, 'success'); if (tsDate.value) loadSlots(); }
    else { showToast(j.message||'재생성 실패', 'error'); }
  });

  if (btnApplyRange) btnApplyRange.addEventListener('click', async ()=>{
    const start_date = tplStartDate.value || tsDate?.value || new Date(Date.now()+86400000).toISOString().slice(0,10);
    const tpl = getTplRows();
    if (tpl.length === 0){ showToast('템플릿 행을 추가하세요.', 'warn'); return; }
    // 템플릿 유효성 검사
    const errs = [];
    const toMin = (t)=>{ const [hh,mm]=t.split(':'); return parseInt(hh,10)*60 + parseInt(mm||'0',10); };
    const sorted = [...tpl].sort((a,b)=> toMin(a.start_time)-toMin(b.start_time));
    for (let i=0;i<sorted.length;i++){
      const it = sorted[i];
      const st = toMin(it.start_time), et = toMin(it.end_time);
      if (!(st < et)) errs.push(`${it.start_time}~${it.end_time} 시간 범위 오류`);
      if ((it.capacity??0) < 0) errs.push(`${it.slot_label||it.slot_code||it.start_time} 정원 음수 불가`);
      if (i>0){ const prev = sorted[i-1]; if (toMin(prev.end_time) > st) errs.push(`${prev.start_time}~${prev.end_time}와 ${it.start_time}~${it.end_time} 겹침`); }
    }
    if (errs.length>0){ showToast('템플릿 오류: '+errs[0], 'error'); return; }
    if (!confirm(`${start_date}부터 1년 간 데이터를 재적용합니다. 진행하시겠습니까?\n(예약이 있는 날짜는 건너뜁니다)`)) return;
    const payload = { start_date, slots_template: tpl };
    const r = await fetch('/admin/api/reservation/timeslots_apply_range.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify(payload), credentials:'same-origin' });
    const j = await r.json();
    if (j && j.success){ showToast(`적용 완료 (일수:${j.processed_dates} · 삭제:${j.deleted_rows} · 추가:${j.inserted_rows})`, 'success'); if (tsDate && tsDate.value) loadSlots(); }
    else { showToast(j.message||'적용 실패', 'error'); }
  });

  if (tsDate && tsDate.value) { try { await loadSlots(); } catch(e){} }
})();
</script>
