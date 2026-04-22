<?php
$pageTitle = '교육프로그램 신청자';
$pageSubtitle = '교육프로그램 신청 현황';

require_once __DIR__ . '/../../config/config.php';
$programId = isset($_GET['program_id']) ? (int)$_GET['program_id'] : 0;
if ($programId <= 0) {
  header('Location: ?page=edu/manage');
  exit;
}
include __DIR__ . '/../../includes/header.php';
?>
<div class="bg-white shadow rounded-lg p-6">
  <div class="flex justify-between items-center mb-6">
    <div>
      <h2 class="text-2xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
      <p class="text-sm text-gray-500">프로그램 ID: <?php echo $programId; ?></p>
    </div>
    <div class="flex gap-2">
      <button id="btnExport" class="px-3 py-2 border border-gray-300 rounded text-sm text-gray-700">CSV 내보내기</button>
      <a href="?page=edu/manage" class="px-3 py-2 border border-gray-300 rounded text-sm text-gray-700">목록</a>
    </div>
  </div>

  <div class="mb-4 flex flex-col sm:flex-row gap-3">
    <div class="flex items-center gap-2">
      <label class="text-sm text-gray-600">회차:</label>
      <input type="number" id="filterRound" class="border rounded px-2 py-1 text-sm w-24" placeholder="전체">
    </div>
    <div class="flex items-center gap-2">
      <label class="text-sm text-gray-600">신청일:</label>
      <input type="date" id="filterDate" class="border rounded px-2 py-1 text-sm">
    </div>
    <div class="sm:ml-auto flex gap-2">
      <input type="text" id="filterKeyword" class="border rounded px-3 py-1 text-sm" placeholder="이름 / 전화 검색">
      <button id="btnFilter" class="px-3 py-1 bg-gray-100 rounded text-sm">검색</button>
      <button id="btnReset" class="px-3 py-1 border border-gray-300 rounded text-sm">초기화</button>
    </div>
  </div>

  <div class="overflow-x-auto">
    <table class="min-w-full text-sm" id="table">
      <thead class="bg-gray-50">
        <tr>
          <th class="px-3 py-2 text-left font-semibold text-gray-600">ID</th>
          <th class="px-3 py-2 text-left font-semibold text-gray-600">이름</th>
          <th class="px-3 py-2 text-left font-semibold text-gray-600">연락처</th>
          <th class="px-3 py-2 text-left font-semibold text-gray-600">단체명</th>
          <th class="px-3 py-2 text-left font-semibold text-gray-600">인원</th>
          <th class="px-3 py-2 text-left font-semibold text-gray-600">신청일</th>
          <th class="px-3 py-2 text-left font-semibold text-gray-600">회차</th>
          <th class="px-3 py-2 text-left font-semibold text-gray-600">등록일</th>
        </tr>
      </thead>
      <tbody id="tbody">
        <tr>
          <td colspan="8" class="px-4 py-6 text-center text-gray-500">데이터를 불러오는 중...</td>
        </tr>
      </tbody>
    </table>
  </div>

  <div id="pagination" class="mt-4 text-sm text-gray-600"></div>
</div>
<script>
const programId = <?php echo $programId; ?>;
let currentPage = 1;

function load(page=1){
  currentPage = page;
  const params = new URLSearchParams({ program_id: programId, page, size: 20 });
  const round = document.getElementById('filterRound').value;
  const date = document.getElementById('filterDate').value;
  const keyword = document.getElementById('filterKeyword').value.trim();
  if (round) params.append('round_no', round);
  if (date) params.append('apply_date', date);
  if (keyword) params.append('q', keyword);
  fetch('/admin/api/edu/apply_list.php?' + params.toString())
    .then(r=>r.json())
    .then(res=>{
      if(!(res && res.success)){ renderEmpty(res.error || '데이터를 불러오지 못했습니다.'); return; }
      renderTable(res.items || []);
      renderPagination(res.total || 0, res.page || page, res.size || 20);
    }).catch(()=>renderEmpty('서버 오류가 발생했습니다.'));
}

function renderEmpty(msg){
  document.getElementById('tbody').innerHTML = `<tr><td colspan="8" class="px-4 py-6 text-center text-gray-500">${msg}</td></tr>`;
  document.getElementById('pagination').textContent = '';
}

function renderTable(items){
  if(!items.length){ renderEmpty('신청 내역이 없습니다.'); return; }
  document.getElementById('tbody').innerHTML = items.map(it=>`
    <tr class="border-b hover:bg-gray-50">
      <td class="px-3 py-2">${it.id}</td>
      <td class="px-3 py-2">${escapeHtml(it.name||'')}</td>
      <td class="px-3 py-2">${escapeHtml(it.phone||'')}</td>
      <td class="px-3 py-2">${escapeHtml(it.group_name||'')}</td>
      <td class="px-3 py-2">${it.people_count ?? '-'}</td>
      <td class="px-3 py-2">${it.apply_date || '-'}</td>
      <td class="px-3 py-2">${it.round_no ?? '-'}</td>
      <td class="px-3 py-2">${it.created_at || '-'}</td>
    </tr>`).join('');
}

function renderPagination(total, page, size){
  if(total <= size){ document.getElementById('pagination').textContent = `총 ${total}건`; return; }
  const last = Math.ceil(total / size);
  let html = `<div class="flex items-center gap-2">총 ${total}건`; 
  html += `<button class="px-2 py-1 border rounded ${page<=1?'text-gray-400':'text-gray-700'}" ${page<=1?'disabled':''} onclick="load(${page-1})">이전</button>`;
  for(let p=1;p<=last;p++){
    html += `<button class="px-2 py-1 border rounded ${p===page?'bg-indigo-50 border-indigo-500 text-indigo-600':'text-gray-700'}" onclick="load(${p})">${p}</button>`;
  }
  html += `<button class="px-2 py-1 border rounded ${page>=last?'text-gray-400':'text-gray-700'}" ${page>=last?'disabled':''} onclick="load(${page+1})">다음</button>`;
  html += '</div>';
  document.getElementById('pagination').innerHTML = html;
}

function escapeHtml(str){
  if(str == null) return '';
  return String(str).replace(/[&<>"]+/g, s=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;' }[s]));
}

document.getElementById('btnFilter').addEventListener('click', ()=>load(1));

document.getElementById('btnReset').addEventListener('click', ()=>{
  document.getElementById('filterRound').value='';
  document.getElementById('filterDate').value='';
  document.getElementById('filterKeyword').value='';
  load(1);
});

document.getElementById('filterKeyword').addEventListener('keydown', e=>{ if(e.key==='Enter'){ e.preventDefault(); load(1);} });

document.getElementById('btnExport').addEventListener('click', () => {
  const rows = [...document.querySelectorAll('#tbody tr')];
  if(!rows.length){ alert('내보낼 데이터가 없습니다.'); return; }
  const header = ['ID','이름','연락처','단체명','인원','신청일','회차','등록일'];
  const data = rows.map(tr=>[...tr.querySelectorAll('td')].map(td=>td.textContent.trim()));
  const csv = [header, ...data].map(arr=>arr.map(v=>'"'+(v||'').replace(/"/g,'""')+'"').join(',')).join('\n');
  const blob = new Blob(["\ufeff"+csv], {type:'text/csv;charset=utf-8;'});
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href=url; a.download='edu_applications_'+programId+'.csv';
  document.body.appendChild(a); a.click(); document.body.removeChild(a);
  URL.revokeObjectURL(url);
});

load();
</script>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
