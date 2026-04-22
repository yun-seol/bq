<?php
$pageTitle = '단체예약 현황';
$pageSubtitle = '날짜/상태/키워드로 검색하고 예약 상태를 변경합니다.';
require_once __DIR__ . '/../../../config/config.php';
include __DIR__ . '/../../../includes/header.php';
?>
<div class="bg-white shadow rounded-lg p-6">
  <div class="flex items-start justify-between mb-6">
    <div>
      <h2 class="text-2xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
      <p class="text-sm text-gray-500">예약 생성은 프론트 페이지에서, 상태변경/점검은 관리자에서 수행합니다.</p>
    </div>
    <div class="flex gap-2">
      <a href="?page=reservation/group/holidays" class="px-3 py-2 border border-gray-300 rounded text-sm text-gray-700">휴일 설정</a>
    </div>
  </div>

  <div class="mb-4 grid grid-cols-1 md:grid-cols-4 gap-3">
    <div>
      <label class="text-sm text-gray-600">시작일</label>
      <input type="date" id="start_date" class="mt-1 block w-full rounded-md border-gray-300 text-sm" />
    </div>
    <div>
      <label class="text-sm text-gray-600">종료일</label>
      <input type="date" id="end_date" class="mt-1 block w-full rounded-md border-gray-300 text-sm" />
    </div>
    <div>
      <label class="text-sm text-gray-600">상태</label>
      <select id="status" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
        <option value="">전체</option>
        <option value="pending">대기</option>
        <option value="confirmed">확정</option>
        <option value="cancelled">취소</option>
      </select>
    </div>
    <div>
      <label class="text-sm text-gray-600">검색(이름/연락처/단체명)</label>
      <input type="text" id="q" class="mt-1 block w-full rounded-md border-gray-300 text-sm" placeholder="검색어">
    </div>
  </div>
  <div class="mb-4 flex gap-2 flex-wrap">
    <button id="btnSearch" class="px-3 py-2 bg-indigo-600 text-white rounded text-sm hover:bg-indigo-700"><i class="fas fa-search mr-1"></i>검색</button>
    <button id="btnReset" class="px-3 py-2 border border-gray-300 rounded text-sm hover:bg-gray-50"><i class="fas fa-undo mr-1"></i>초기화</button>
    <div class="flex-1"></div>
    <button id="btnExcel" class="px-3 py-2 border border-green-600 text-green-700 rounded text-sm hover:bg-green-50"><i class="fas fa-file-excel mr-1"></i>엑셀 출력</button>
    <button id="btnPdf" class="px-3 py-2 border border-red-600 text-red-700 rounded text-sm hover:bg-red-50"><i class="fas fa-file-pdf mr-1"></i>PDF 출력</button>
  </div>

  <div class="overflow-x-auto">
    <table class="min-w-full text-sm">
      <thead class="bg-gray-50">
        <tr>
          <th class="px-3 py-2 text-left">ID</th>
          <th class="px-3 py-2 text-left">예약일</th>
          <th class="px-3 py-2 text-left">회차</th>
          <th class="px-3 py-2 text-left">이름</th>
          <th class="px-3 py-2 text-left">연락처</th>
          <th class="px-3 py-2 text-left">단체명</th>
          <th class="px-3 py-2 text-left">인원</th>
          <th class="px-3 py-2 text-left">상태</th>
          <th class="px-3 py-2 text-left">메모</th>
          <th class="px-3 py-2 text-left">등록일</th>
          <th class="px-3 py-2 text-left">관리</th>
        </tr>
      </thead>
      <tbody id="rows">
        <tr><td colspan="11" class="px-4 py-8 text-center text-gray-500">데이터를 불러오는 중...</td></tr>
      </tbody>
    </table>
  </div>
  <div id="pager" class="mt-4 text-sm text-gray-600"></div>
</div>

<div id="detailOverlay" class="fixed inset-0 bg-black/50 hidden z-40"></div>
<div id="detailModal" class="fixed inset-0 hidden z-50">
  <div class="min-h-full flex items-center justify-center p-4">
    <div class="bg-white rounded-lg shadow-lg w-full max-w-2xl">
      <div class="flex items-center justify-between px-4 py-3 border-b">
        <div class="font-semibold text-gray-900">단체 예약 인원 구성</div>
        <button type="button" id="detailClose" class="px-2 py-1 border rounded text-sm">닫기</button>
      </div>
      <div class="p-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-2 text-sm mb-3">
          <div><span class="text-gray-500">예약일</span> <span id="d_reserved_date" class="font-medium text-gray-900"></span></div>
          <div><span class="text-gray-500">회차</span> <span id="d_slot_code" class="font-medium text-gray-900"></span></div>
          <div><span class="text-gray-500">예약자</span> <span id="d_name" class="font-medium text-gray-900"></span></div>
          <div><span class="text-gray-500">연락처</span> <span id="d_phone" class="font-medium text-gray-900"></span></div>
          <div><span class="text-gray-500">단체명</span> <span id="d_group" class="font-medium text-gray-900"></span></div>
          <div><span class="text-gray-500">총 인원</span> <span id="d_people" class="font-medium text-gray-900"></span></div>
        </div>
        <div class="border rounded">
          <table class="min-w-full text-sm">
            <thead class="bg-gray-50">
              <tr>
                <th class="px-3 py-2 text-left">구분</th>
                <th class="px-3 py-2 text-right">인원</th>
                <th class="px-3 py-2 text-right">단가</th>
                <th class="px-3 py-2 text-right">소계</th>
              </tr>
            </thead>
            <tbody id="d_breakdown_rows"></tbody>
          </table>
        </div>
        <div class="mt-3 flex items-center justify-end gap-3">
          <div class="text-sm text-gray-500">예상 총금액</div>
          <div id="d_total_amount" class="text-lg font-semibold text-gray-900"></div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
let currentPage = 1;
function load(page=1){
  currentPage = page;
  const params = new URLSearchParams({ page, size: 20 });
  const sd = document.getElementById('start_date').value; if(sd) params.append('start_date', sd);
  const ed = document.getElementById('end_date').value; if(ed) params.append('end_date', ed);
  const st = document.getElementById('status').value; if(st) params.append('status', st);
  const q = document.getElementById('q').value.trim(); if(q) params.append('q', q);
  fetch('/admin/api/reservation/list.php?'+params.toString())
    .then(r=>r.json())
    .then(res=>{
      if(!(res&&res.success)){ renderEmpty(res.message||'목록 로드 실패'); return; }
      renderRows(res.items||[]);
      renderPager(res.total||0, res.page||page, res.size||20);
    }).catch(()=>renderEmpty('서버 오류'));
}
function renderEmpty(msg){ document.getElementById('rows').innerHTML = `<tr><td colspan="11" class="px-4 py-8 text-center text-gray-500">${msg}</td></tr>`; document.getElementById('pager').textContent=''; }
function renderRows(items){
  if(!items.length){ renderEmpty('데이터가 없습니다.'); return; }
  document.getElementById('rows').innerHTML = items.map(it=>{
    const badge = it.status==='confirmed'?'bg-green-100 text-green-700':(it.status==='cancelled'?'bg-red-100 text-red-700':'bg-yellow-100 text-yellow-700');
    const dataAttr = escapeHtml(JSON.stringify(it||{}));
    const canConfirm = it.status !== 'cancelled';
    const slotText = fmtSlot(it.slot_code);
    const peopleText = `${slotText||''} / ${it.people_count??''}`.trim();
    return `
    <tr class="border-b hover:bg-gray-50">
      <td class="px-3 py-2">${it.id}</td>
      <td class="px-3 py-2">${it.reserved_date||''}</td>
      <td class="px-3 py-2">${escapeHtml(slotText||'')}</td>
      <td class="px-3 py-2">${escapeHtml(it.name||'')}</td>
      <td class="px-3 py-2">${escapeHtml(it.phone||'')}</td>
      <td class="px-3 py-2">${escapeHtml(it.group_name||'')}</td>
      <td class="px-3 py-2">${escapeHtml(peopleText)}</td>
      <td class="px-3 py-2"><span class="px-2 py-1 rounded ${badge}">${it.status}</span></td>
      <td class="px-3 py-2">${escapeHtml(it.memo||'')}</td>
      <td class="px-3 py-2">${it.created_at||''}</td>
      <td class="px-3 py-2 flex gap-1">
        <button class="px-2 py-1 text-xs border rounded" data-item="${dataAttr}" onclick="openDetail(this)">구성</button>
        <button class="px-2 py-1 text-xs border rounded" onclick="setStatus(${it.id},'pending')">대기</button>
        ${canConfirm ? `<button class=\"px-2 py-1 text-xs border rounded bg-green-600 text-white\" onclick=\"setStatus(${it.id},'confirmed')\">확정</button>` : ``}
        <button class="px-2 py-1 text-xs border rounded bg-red-600 text-white" onclick="setStatus(${it.id},'cancelled')">취소</button>
      </td>
    </tr>`;
  }).join('');
}
function renderPager(total,page,size){
  if(total<=size){ document.getElementById('pager').textContent = `총 ${total}건`; return; }
  const last = Math.ceil(total/size);
  let html = `<div class="flex items-center gap-2">총 ${total}건`;
  html += `<button class="px-2 py-1 border rounded ${page<=1?'text-gray-400':'text-gray-700'}" ${page<=1?'disabled':''} onclick="load(${page-1})">이전</button>`;
  for(let i=1;i<=last;i++){ html += `<button class="px-2 py-1 border rounded ${i===page?'bg-indigo-50 border-indigo-500 text-indigo-600':'text-gray-700'}" onclick="load(${i})">${i}</button>`; }
  html += `<button class="px-2 py-1 border rounded ${page>=last?'text-gray-400':'text-gray-700'}" ${page>=last?'disabled':''} onclick="load(${page+1})">다음</button>`;
  html += '</div>';
  document.getElementById('pager').innerHTML = html;
}
function setStatus(id,status){
  if(!confirm('상태를 변경하시겠습니까?')) return;
  fetch('/admin/api/reservation/update_status.php',{ method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({id,status}) })
    .then(r=>r.json()).then(res=>{
      if(res&&res.success){
        if(status==='cancelled') alert('취소되었습니다.');
        load(currentPage);
      } else {
        alert(res.message||'변경 실패');
      }
    })
    .catch(()=>alert('서버 오류'));
}
function escapeHtml(s){ if(s==null)return ''; return String(s).replace(/[&<>"']/g, c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;'}[c])); }

const detailOverlay = document.getElementById('detailOverlay');
const detailModal = document.getElementById('detailModal');
const detailClose = document.getElementById('detailClose');
function closeDetail(){
  if(detailOverlay) detailOverlay.classList.add('hidden');
  if(detailModal) detailModal.classList.add('hidden');
}
if(detailOverlay) detailOverlay.addEventListener('click', closeDetail);
if(detailClose) detailClose.addEventListener('click', closeDetail);

function fmtNum(n){
  const x = parseInt(n||'0',10);
  if (isNaN(x)) return '0';
  return x.toLocaleString();
}

function fmtSlot(code){
  if (code == null) return '';
  const s = String(code).trim();
  const m = s.match(/^(\d{1,2})-(\d{1,2})$/);
  if (m){
    const st = String(m[1]).padStart(2,'0')+':00';
    const et = String(m[2]).padStart(2,'0')+':00';
    return `${st} ~ ${et}`;
  }
  return s;
}

function normalizeBreakdown(it){
  let bd = null;
  try {
    if (it && it.pricing_breakdown) bd = JSON.parse(it.pricing_breakdown);
  } catch(e) { bd = null; }
  if (Array.isArray(bd) && bd.length > 0) {
    return bd.map(r=>({
      label: (r.label||r.code||''),
      count: parseInt(r.count||0,10)||0,
      amount: parseInt(r.amount||0,10)||0,
      subtotal: parseInt(r.subtotal||0,10)||((parseInt(r.count||0,10)||0)*(parseInt(r.amount||0,10)||0))
    })).filter(r=>r.count>0);
  }
  const child = parseInt(it.child_count||0,10)||0;
  const teen = parseInt(it.teen_count||0,10)||0;
  const adult = parseInt(it.adult_count||0,10)||0;
  const out = [];
  if (child>0) out.push({ label:'어린이', count:child, amount:0, subtotal:0 });
  if (teen>0) out.push({ label:'청소년·군인', count:teen, amount:0, subtotal:0 });
  if (adult>0) out.push({ label:'일반', count:adult, amount:0, subtotal:0 });
  return out;
}

function openDetail(btn){
  let it = null;
  try { it = JSON.parse(btn.dataset.item||'{}'); } catch(e){ it = {}; }
  document.getElementById('d_reserved_date').textContent = it.reserved_date||'';
  document.getElementById('d_slot_code').textContent = it.slot_code||'';
  document.getElementById('d_name').textContent = it.name||'';
  document.getElementById('d_phone').textContent = it.phone||'';
  document.getElementById('d_group').textContent = it.group_name||'';
  document.getElementById('d_people').textContent = fmtNum(it.people_count||0);

  const tbody = document.getElementById('d_breakdown_rows');
  const rows = [];
  const bd = normalizeBreakdown(it);
  bd.forEach(r=>{
    rows.push(`
      <tr class="border-t">
        <td class="px-3 py-2 text-left">${escapeHtml(r.label||'')}</td>
        <td class="px-3 py-2 text-right">${fmtNum(r.count)}</td>
        <td class="px-3 py-2 text-right">${r.amount?fmtNum(r.amount):'-'}</td>
        <td class="px-3 py-2 text-right">${r.subtotal?fmtNum(r.subtotal):'-'}</td>
      </tr>`);
  });
  const free = parseInt(it.free_count||0,10)||0;
  if (free > 0) {
    rows.push(`
      <tr class="border-t">
        <td class="px-3 py-2 text-left">무료</td>
        <td class="px-3 py-2 text-right">${fmtNum(free)}</td>
        <td class="px-3 py-2 text-right">0</td>
        <td class="px-3 py-2 text-right">0</td>
      </tr>`);
  }
  tbody.innerHTML = rows.length ? rows.join('') : `<tr><td colspan="4" class="px-3 py-4 text-center text-gray-500">구성 정보가 없습니다.</td></tr>`;

  document.getElementById('d_total_amount').textContent = fmtNum(it.total_amount||0) + '원';

  if(detailOverlay) detailOverlay.classList.remove('hidden');
  if(detailModal) detailModal.classList.remove('hidden');
}

document.getElementById('btnSearch').addEventListener('click', ()=>load(1));
document.getElementById('btnReset').addEventListener('click', ()=>{ ['start_date','end_date','status','q'].forEach(id=>{ const el=document.getElementById(id); if(el.tagName==='SELECT') el.value=''; else el.value='';}); load(1); });

// Export Handlers
function getExportParams() {
  const params = new URLSearchParams();
  const sd = document.getElementById('start_date').value; if(sd) params.append('start_date', sd);
  const ed = document.getElementById('end_date').value; if(ed) params.append('end_date', ed);
  const st = document.getElementById('status').value; if(st) params.append('status', st);
  const q = document.getElementById('q').value.trim(); if(q) params.append('q', q);
  return params.toString();
}
document.getElementById('btnExcel').addEventListener('click', () => {
  const query = getExportParams();
  if (!document.getElementById('start_date').value && !document.getElementById('end_date').value) {
    if(!confirm('날짜를 선택하지 않으면 전체 데이터가 출력될 수 있습니다. 계속하시겠습니까?')) return;
  }
  window.location.href = '/admin/api/reservation/export_excel.php?' + query;
});
document.getElementById('btnPdf').addEventListener('click', () => {
  const query = getExportParams();
  window.open('/admin/api/reservation/export_pdf.php?' + query, '_blank');
});

load();
</script>
<?php include __DIR__ . '/../../../includes/footer.php'; ?>
