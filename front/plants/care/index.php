<?php
require_once '../../includes/config.php';
include_once __DIR__ . '/../../includes/header.php';
include_once __DIR__ . '/../../includes/page-hero.php';
// 컨텐츠 버퍼링 시작
ob_start();
?>

<div class="board-header" id="boards-header">
    <div class="container">
    <span class="page-top-label">Botanical Garden</span>
      <h4 class="page-top-title">식물 가꾸기</h4>
      <p class="page-top-subtitle">우리 집을 푸르게 만드는 나만의 정원 레시피</p>
      <h5 class="page-top-content">초보 홈가드너도 쉽게 따라 할 수 있는 식물별 관리 및 재배 노하우</h5>
  
           
        <div class="board-wrap" id="boards-list-content">
            <main class="main-content">
            
                   
            <div class="searchbox" id="boards-search-contaier" style="display:flex;gap:8px;align-items:center;margin-bottom:12px;">
                <style>
                  .searchbox select,.searchbox input{border:1px solid #e5e7eb;border-radius:8px;padding:8px 10px;background:#fff;color:#111827}
                  .searchbox select{min-width:120px}
                  .searchbox button{border:1px solid #111827;background:#111827;color:#fff;border-radius:8px;padding:8px 14px;cursor:pointer}
                  .gallery-grid{display:grid;grid-template-columns:repeat(1,minmax(0,1fr));gap:16px;list-style:none;padding:0;margin:20px 0}
                  @media (min-width:640px){.gallery-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
                  @media (min-width:1024px){.gallery-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
                  .card{border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;background:#fff;display:flex;flex-direction:column;box-shadow:0 1px 2px rgba(0,0,0,0.04)}
                  .card:hover{box-shadow:0 4px 12px rgba(0,0,0,0.08)}
                  .card-thumb{background:#f3f4f6;aspect-ratio:4/3;display:block;overflow:hidden}
                  .card-thumb img{width:100%;height:100%;object-fit:cover;display:block}
                  .card-body{padding:12px}
                  .card-title{font-weight:600;margin:0 0 6px;line-height:1.3}
                  .card-title a{text-decoration:none;color:#111827}
                  .card-meta{font-size:12px;color:#6b7280;display:flex;justify-content:space-between}
                  .pagination{display:flex;gap:6px;justify-content:center;margin-top:16px}
                  .pagination a{padding:6px 10px;border:1px solid #e5e7eb;border-radius:4px;color:#374151;text-decoration:none}
                  .pagination a.current{background:#111827;color:#fff;border-color:#111827}
                </style>
                <select id="searchType">
                    <option value="all">전체</option>
                    <option value="title">제목</option>
                    <option value="summary">내용</option>
                </select>
                <input id="q" type="text" placeholder="검색어를 입력하세요" style="flex:1;">
                <button id="btnSearch">검색</button>
            </div>

           

            <ul class="gallery-grid" id="galleryList"></ul>

            <div class="pagination" id="galleryPagination">
                <a href="#" class="prev">‹</a>
                <a href="#" class="current">1</a>
                <a href="#">2</a>
                <a href="#">3</a>
                <a href="#" class="next">›</a>
            </div>

            <script>
            // 스키마 보장 (최초 1회, 실패 무시): botanical_gardening_* 보드 테이블 생성
            try {
              fetch('/admin/api/boards/index.php', {
                method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
                body:'action=create_schema&table=botanical_gardening', credentials:'same-origin'
              });
            } catch(e){}

            let page = 1;
            const perPage = 12;
            function escapeHtml(s){ if(s==null) return ''; return String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;'}[c])); }
            function fmtDate(dt){ if(!dt) return ''; try{ const d=new Date(dt.replace(' ','T')); return d.toISOString().slice(0,10).replace(/-/g,'.'); }catch(e){ return dt; } }
            function formatPeriod(a,b){ if(!a&&!b) return '-'; return (fmtDate(a)||'-')+' ~ '+(fmtDate(b)||'-'); }

            async function loadList(p=1){
              page = p;
              const q = document.getElementById('q').value.trim();
              const stSel = document.getElementById('searchType');
              const st = stSel ? stSel.value : 'all';
              const map = { all:'title_content', title:'title', summary:'content' };
              const search_type = map[st] || 'title_content';
              const url = `/api/care/list.php?t=gardening&page=${p}&per_page=${perPage}&search_type=${encodeURIComponent(search_type)}` + (q?`&q=${encodeURIComponent(q)}`:'');
              const listEl = document.getElementById('galleryList');
              const pagEl = document.getElementById('galleryPagination');
              listEl.innerHTML = '<li>로딩 중...</li>';
              try{
                const r = await fetch(url, { credentials:'same-origin' });
                const j = await r.json();
                if(!(j&&j.success&&j.data)) throw new Error('로드 실패');
                const items = (j.data.items)||[];
                const total = (j.data.pagination&&j.data.pagination.total)||0;
                renderRows(items);
                renderPagination(total, page, perPage);
              }catch(e){
                listEl.innerHTML = '<li>목록을 불러오지 못했습니다.</li>';
              }
            }

            function renderRows(items){
              const box = document.getElementById('galleryList');
              if(!items.length){ box.innerHTML = '<li>등록된 게시물이 없습니다.</li>'; return; }
              box.innerHTML = items.map(it=>{
                const href = `<?php echo url('/plants/care/view.php'); ?>?id=${encodeURIComponent(it.id)}`;
                const created = it.created_at ? fmtDate(it.created_at) : '';
                const img = it.thumb_url || it.thumbnail_url || '/assets/images/placeholder.jpg';
                return `
                  <li class=\"card\" onclick=\"location.href='${href}'\" style=\"cursor:pointer;\">
                    <a href=\"${href}\" class=\"card-thumb\">
                      ${img ? `<img src=\"${img}\" alt=\"thumb\">` : '<div style=\"background:#f3f4f6;width:100%;height:100%;\"></div>'}
                    </a>
                    <div class=\"card-body\">
                      <h3 class=\"card-title\"><a href=\"${href}\">${escapeHtml(it.title||'')}</a></h3>
                      <div class=\"card-meta\"><span>${escapeHtml(it.username||'관리자')}</span><span>${created}</span></div>
                    </div>
                  </li>`;
              }).join('');
            }

            function renderPagination(total,current,per){
              const pagEl = document.getElementById('galleryPagination');
              if(total<=per){ pagEl.innerHTML = ''; return; }
              const last = Math.ceil(total/per);
              let html = '';
              const mk = (p, label, cls='')=>`<a href="#" class="${cls}" onclick="event.preventDefault();loadList(${p});">${label}</a>`;
              if(current>1) html += mk(current-1,'‹','prev');
              const pad = 2; const s = Math.max(1, current - pad); const e = Math.min(last, current + pad);
              for(let i=s;i<=e;i++){ html += mk(i, i, i===current?'current':''); }
              if(current<last) html += mk(current+1,'›','next');
              pagEl.innerHTML = html;
            }

            if(document.getElementById('btnSearch')){
              document.getElementById('btnSearch').addEventListener('click', ()=>loadList(1));
            }
            // 초기 로드
            loadList(1);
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
