<?php /* Plants Portal: 초성/검색/#태그 + 목록 */ ?>
<div class="container">
    <span class="page-top-label">Botanical Garden</span>
    <h4 class="page-top-title">식물 도감</h4>
    <p class="page-top-subtitle">지식과 재미가 가득한 식물 탐험 가이드</p>
    <h5 class="page-top-content">초성, 검색으로 쉽고 빠르게 찾아보는 환호 식물원의 모든 식물 정보</h5>

  <div class="plants-filters" style="margin:12px 0;">
    <style>
      .btn-initial{padding:6px 10px;border:1px solid #e5e7eb;border-radius:3px;background:#fff;cursor:pointer;transition:all 0.2s;}
      .btn-initial:hover{background:#f3f4f6;}
      .btn-initial.active{background:#2c5530;color:#fff;border-color:#2c5530;}
      .btn-initial[data-initial=""]{border-radius:9999px;}
    </style>
    <div class="initials" style="display:flex;flex-wrap:wrap;gap:6px;margin-bottom:8px;">
      <?php $inis = ['ㄱ','ㄴ','ㄷ','ㄹ','ㅁ','ㅂ','ㅅ','ㅇ','ㅈ','ㅊ','ㅋ','ㅌ','ㅎ']; foreach($inis as $i): ?>
        <button class="btn-initial" data-initial="<?php echo $i; ?>">
          <?php echo $i; ?>
        </button>
      <?php endforeach; ?>
      <button class="btn-initial active" data-initial="">전체</button>
    </div>
    <div class="searchbox" id="boards-search-contaier" style="display:flex;gap:8px;align-items:center;margin-bottom:12px;">
                <style>
                  .searchbox select,.searchbox input{border:1px solid #e5e7eb;border-radius:8px;padding:8px 10px;background:#fff;color:#111827}
                  .searchbox select{min-width:120px}
                  .searchbox button{border:1px solid #111827;background:#111827;color:#fff;border-radius:8px;padding:8px 14px;cursor:pointer}
                </style>
                <select id="searchType">
                    <option value="all">전체</option>
                    <option value="title">제목</option>
                    <option value="summary">내용</option>
                </select>
                <input id="q" type="text" placeholder="검색어를 입력하세요" style="flex:1;">
                <button id="btnSearch">검색</button>
  </div>

  <div id="plantsList" class="program-grid"></div>
  <div id="pager" class="pager" style="margin-top:12px;"></div>
  
</div>

<script>
// 스키마 보장 (최초 1회, 실패 무시)
try { fetch('/admin/api/plants/ensure_schema.php', { credentials:'same-origin' }); } catch(e){}
let currentPage = 1;
let currentInitial = '';
function loadPlants(page=1){
  currentPage = page;
  const qEl = document.getElementById('q');
  const tagEl = document.getElementById('tag');
  const q = qEl ? qEl.value.trim() : '';
  const tag = tagEl ? tagEl.value.trim().replace(/^#+/, '') : '';
  const params = new URLSearchParams({ page, size: 20 });
  if (q) params.append('q', q);
  if (tag) params.append('tag', tag);
  if (currentInitial) params.append('initial', currentInitial);
  const typeEl = document.getElementById('searchType');
  if (typeEl && typeEl.value && typeEl.value !== 'all') params.append('type', typeEl.value);
  console.log('Loading plants with params:', params.toString());
  fetch('/api/plants/list.php?'+params.toString())
    .then(r=>r.json())
    .then(res=>{
      if(!(res&&res.success)){ renderEmpty(res.message||'목록 로드 실패'); return; }
      renderRows(res.items||[]);
      renderPager(res.total||0, res.page||page, res.size||20);
    }).catch(()=>renderEmpty('서버 오류'));
}
function renderEmpty(msg){
  const box = document.getElementById('plantsList');
  if (box) { box.innerHTML = `<div class=\"empty\" style=\"padding:16px;color:#6b7280;border:1px dashed #e5e7eb;border-radius:8px;\">${escapeHtml(msg||'결과가 없습니다.')}</div>`; }
  const p = document.getElementById('pager');
  if (p) { p.textContent = ''; }
  }
function renderRows(items){
  const box = document.getElementById('plantsList');
  if(!items.length){ renderEmpty('검색 결과가 없습니다.'); return; }
  box.innerHTML = items.map(it=>{
    const tags = (it.tags||'').split(',').filter(Boolean).slice(0,5).map(t=>{
      const v = t.trim();
      return `<span class=\"tag\" data-tag=\"${escapeHtml(v)}\">#${escapeHtml(v)}</span>`;
    }).join(' ');
    const href = `<?php echo url('/plants/introduction/view.php'); ?>?id=${encodeURIComponent(it.id)}`;
    const imgHtml = it.thumb_url ? `<img src="${it.thumb_url}" alt="thumb">` : '<div style="background:#f3f4f6;padding:40px;text-align:center;color:#9ca3af;">이미지 준비중</div>';
    return `
      <div class="program-card" style="cursor:pointer;" onclick="location.href='${href}'">
        <a class="program-image" href="${href}">${imgHtml}</a>
        <div class="program-content">
          <h3 class="program-title"><a href="${href}">${escapeHtml(it.korean_name||'')}</a></h3>
          <div class="program-info"><span>${escapeHtml(it.scientific_name||'')}</span>${it.english_name?`<span>${escapeHtml(it.english_name)}</span>`:''}</div>
          <p class="program-description">${tags||'&nbsp;'}</p>
        </div>
      </div>`;
  }).join('');
}
function renderPager(total,page,size){
  const p = document.getElementById('pager');
  if(!p){ return; }
  if(total<=size){ p.textContent = `총 ${total}개`; return; }
  const last = Math.max(1, Math.ceil(total / size));
  const win = 5;
  let start = Math.max(1, page - Math.floor(win/2));
  let end = Math.min(last, start + win - 1);
  start = Math.max(1, end - win + 1);
  let html = `<div class=\"pager-inner\">총 ${total}개`;
  html += `<button class=\"pager-btn\" ${page<=1?'disabled':''} onclick=\"loadPlants(${page-1})\">이전</button>`;
  for(let i=start;i<=end;i++) html += `<button class=\"pager-btn ${i===page?'active':''}\" onclick=\"loadPlants(${i})\">${i}</button>`;
  html += `<button class=\"pager-btn\" ${page>=last?'disabled':''} onclick=\"loadPlants(${page+1})\">다음</button></div>`;
  p.innerHTML = html;
}
function escapeHtml(s){ if(s==null) return ''; return String(s).replace(/[&<>\"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','\"':'&quot;','\'':'&#39;'}[c])); }

 document.addEventListener('DOMContentLoaded', function(){
   document.querySelectorAll('.btn-initial').forEach(btn=>{
    btn.addEventListener('click', ()=>{ 
      currentInitial = btn.dataset.initial || ''; 
      document.querySelectorAll('.btn-initial').forEach(b=>b.classList.remove('active'));
      btn.classList.add('active');
      loadPlants(1); 
    });
  });
  const bs = document.getElementById('btnSearch'); if(bs) bs.addEventListener('click', ()=>loadPlants(1));
  const q = document.getElementById('q'); if(q) q.addEventListener('keydown', e=>{ if(e.key==='Enter'){ e.preventDefault(); loadPlants(1);} });
  const tg = document.getElementById('tag'); if(tg) tg.addEventListener('keydown', e=>{ if(e.key==='Enter'){ e.preventDefault(); loadPlants(1);} });
  const list = document.getElementById('plantsList');
  if (list) list.addEventListener('click', function(e){
    const el = e.target;
    if (el && el.classList && el.classList.contains('tag')){
      const v = el.getAttribute('data-tag')||'';
      const input = document.getElementById('tag');
      if (input) input.value = v;
      loadPlants(1);
      e.preventDefault();
      e.stopPropagation();
    }
  });
  loadPlants();
});
</script>
