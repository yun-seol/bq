<?php
/**
 * Statistics - Visits Overview
 */

$pageTitle = '접속 통계';
$pageSubtitle = '일별 / 월별 / 연도별 접속 통계';

include __DIR__ . '/../../includes/header.php';
?>

<div class="bg-white shadow rounded-lg p-6">
  <div class="flex justify-between items-center mb-6">
    <h2 class="text-xl font-semibold text-gray-900"><?php echo $pageSubtitle; ?></h2>
  </div>

  <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <div>
      <label class="block text-sm font-medium text-gray-700">구분</label>
      <select id="granularity" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 h-10">
        <option value="daily">일별</option>
        <option value="monthly">월별</option>
        <option value="yearly">연도별</option>
      </select>
    </div>
    <div>
      <label class="block text-sm font-medium text-gray-700">시작일</label>
      <input type="date" id="fromDate" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 h-10">
    </div>
    <div>
      <label class="block text-sm font-medium text-gray-700">종료일</label>
      <input type="date" id="toDate" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-indigo-500 focus:border-indigo-500 h-10">
    </div>
    <div class="flex items-end">
      <button id="searchBtn" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700">조회</button>
    </div>
  </div>

  <div class="overflow-x-auto">
    <table class="min-w-full divide-y divide-gray-200">
      <thead class="bg-gray-50">
        <tr>
          <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">구분</th>
          <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">방문수</th>
          <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">고유 IP 수</th>
        </tr>
      </thead>
      <tbody id="statsBody" class="bg-white divide-y divide-gray-200">
        <tr>
          <td colspan="3" class="px-6 py-8 text-center text-sm text-gray-500">
            통계를 불러오는 중...
          </td>
        </tr>
      </tbody>
    </table>
  </div>
  <div class="mt-6">
    <h3 class="text-sm font-medium text-gray-700 mb-2">시각화</h3>
    <canvas id="statsChart" height="120"></canvas>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
$(function(){
  // Defaults: set date range for last 30 days
  const today = new Date();
  const prior = new Date(); prior.setDate(today.getDate()-30);
  $('#toDate').val(today.toISOString().slice(0,10));
  $('#fromDate').val(prior.toISOString().slice(0,10));

  $('#searchBtn, #granularity').on('click change', loadStats);
  loadStats();
});

function buildAuthHeaders(){
  const headers = {};
  const apiKey = '<?php echo isset($currentUser) && !empty($currentUser->api_key) ? htmlspecialchars($currentUser->api_key, ENT_QUOTES) : '';?>';
  if (apiKey) { headers['X-API-KEY'] = apiKey; }
  return headers;
}

let __chart;
function loadStats(){
  const granularity = $('#granularity').val();
  const from = $('#fromDate').val();
  const to = $('#toDate').val();

  $('#statsBody').html('<tr><td colspan="3" class="px-6 py-8 text-center text-sm text-gray-500">통계를 불러오는 중...</td></tr>');

  function handleSuccess(res){
      if (!res.success) {
        $('#statsBody').html('<tr><td colspan="3" class="px-6 py-8 text-center text-sm text-red-500">'+(res.message||'통계를 불러올 수 없습니다.')+'</td></tr>');
        return;
      }
      const raw = (res.data && res.data.items) ? res.data.items : [];
      // build dictionary
      const map = {}; raw.forEach(r=>{ map[String(r.label)]= { v: Number(r.visits)||0, u: Number(r.unique_ips)||0 }; });
      // build full labels list
      const out = buildFullSeries(granularity, from, to, map);
      const items = out.items;
      if (items.length === 0) {
        $('#statsBody').html('<tr><td colspan="3" class="px-6 py-8 text-center text-sm text-gray-500">데이터가 없습니다.</td></tr>');
        renderChart([], [], [], granularity);
        return;
      }
      let html='';
      items.forEach(function(row){
        const label = row.label || '-';
        html += `
          <tr>
            <td class="px-6 py-3 text-sm text-gray-900">${label}</td>
            <td class="px-6 py-3 text-sm text-gray-900 text-right">${row.visits}</td>
            <td class="px-6 py-3 text-sm text-gray-900 text-right">${row.unique_ips}</td>
          </tr>`;
      });
      $('#statsBody').html(html);

      renderChart(out.labels, out.visits, out.unique, granularity);
    }

  function request(url, triedFallback){
    $.ajax({
      url: url,
      type: 'GET',
      data: { granularity, from, to },
      headers: buildAuthHeaders(),
      xhrFields: { withCredentials: true },
      success: handleSuccess,
      error: function(xhr){
        if (xhr && xhr.status === 404 && !triedFallback) {
          request('/admin/api/index.php?resource=statistics', true);
          return;
        }
        $('#statsBody').html('<tr><td colspan="3" class="px-6 py-8 text-center text-sm text-red-500">서버 오류</td></tr>');
      }
    });
  }

  // Try pretty URL first, then fallback
  request('/admin/api/statistics', false);
}

// 빈 구간 0 보간용 시리즈 생성
function buildFullSeries(gran, from, to, map){
  const labels=[]; const visits=[]; const unique=[]; const items=[];
  if (!from || !to) {
    // fallback: 사전순 정렬된 기존 키들 사용
    const keys = Object.keys(map).sort();
    keys.forEach(k=>{ labels.push(k); const m=map[k]||{v:0,u:0}; visits.push(m.v); unique.push(m.u); items.push({label:k, visits:m.v, unique_ips:m.u}); });
    return { labels, visits, unique, items };
  }
  if (gran === 'yearly') {
    const y1 = parseInt(from.slice(0,4),10); const y2 = parseInt(to.slice(0,4),10);
    for (let y=y1; y<=y2; y++) { const k=String(y); const m=map[k]||{v:0,u:0}; labels.push(k); visits.push(m.v); unique.push(m.u); items.push({label:k, visits:m.v, unique_ips:m.u}); }
  } else if (gran === 'monthly') {
    let y = parseInt(from.slice(0,4),10); let m = parseInt(from.slice(5,7),10);
    const y2 = parseInt(to.slice(0,4),10); const m2 = parseInt(to.slice(5,7),10);
    while (y < y2 || (y===y2 && m<=m2)) { const k = `${y}-${String(m).padStart(2,'0')}`; const mm=map[k]||{v:0,u:0}; labels.push(k); visits.push(mm.v); unique.push(mm.u); items.push({label:k, visits:mm.v, unique_ips:mm.u}); m++; if (m>12) { m=1; y++; } }
  } else {
    const start = new Date(from); const end = new Date(to);
    for (let d=new Date(start); d<=end; d.setDate(d.getDate()+1)){
      const k = d.toISOString().slice(0,10);
      const m = map[k]||{v:0,u:0}; labels.push(k); visits.push(m.v); unique.push(m.u); items.push({label:k, visits:m.v, unique_ips:m.u});
    }
  }
  return { labels, visits, unique, items };
}

function renderChart(labels, visits, unique, gran){
  const ctx = document.getElementById('statsChart'); if (!ctx) return;
  const data = {
    labels,
    datasets: [
      { label: '방문수', data: visits, borderColor: '#4f46e5', backgroundColor: 'rgba(79,70,229,0.15)', tension: 0.2, fill: true },
      { label: '고유 IP', data: unique, borderColor: '#16a34a', backgroundColor: 'rgba(22,163,74,0.12)', tension: 0.2, fill: true }
    ]
  };
  const options = { responsive: true, interaction: { mode: 'index', intersect: false }, stacked: false, plugins: { legend: { position: 'bottom' } }, scales: { x: { ticks: { autoSkip: true, maxTicksLimit: 12 } }, y: { beginAtZero: true, precision: 0 } } };
  if (__chart) { __chart.data = data; __chart.options = options; __chart.update(); }
  else { __chart = new Chart(ctx, { type: 'line', data, options }); }
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
