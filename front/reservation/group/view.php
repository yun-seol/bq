<?php
require_once '../../includes/config.php';
include_once __DIR__ . '/../../includes/header.php';
include_once __DIR__ . '/../../includes/page-hero.php';
// 컨텐츠 버퍼링 시작
ob_start();
?>

<div class="content-section" id="gallery-view">
    <div class="container">
        <div class="content-grid">
            <main class="main-content">
            <style>
              .view_head{border-bottom:1px solid #e5e7eb;padding-bottom:12px;margin-bottom:16px}
              .view_title{margin:0 0 6px;font-size:22px;font-weight:700}
              .view_meta{color:#6b7280;font-size:13px;display:flex;gap:10px;flex-wrap:wrap}
              .view_contents{display:grid;grid-template-columns:1fr;gap:16px;align-items:start;margin-top:12px}
              @media(min-width: 900px){.view_contents{grid-template-columns: 1.1fr .9fr}}
              .view_thumb{background:#f3f4f6;aspect-ratio:16/9;border-radius:8px;overflow:hidden}
              .view_thumb img{width:100%;height:100%;object-fit:cover;display:block}
              .view-content-box ul{list-style:none;margin:0;padding:0;display:grid;gap:8px}
              .view-content-box li{display:flex;gap:10px;align-items:center;border:1px solid #eef2f7;border-radius:10px;padding:10px 12px;background:#fff}
              .view-content-box .labels{flex:0 0 90px;font-weight:600;color:#111827}
              .view-content-box .values{flex:1;color:#374151}
              .view_summary{margin:8px 0;color:#374151}
              .view_desc{margin-top:16px}
              .view_bottom{display:flex;justify-content:space-between;gap:8px;margin-top:20px}
              .btn{display:inline-block;border:1px solid #e5e7eb;background:#fff;padding:8px 12px;border-radius:6px;text-decoration:none;color:#111827}
              .btn-primary{background:#111827;color:#fff;border-color:#111827}

              /* Modal */
              .modal-overlay{ position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:1000; opacity:0; transition:opacity .2s ease; }
              .modal{ position:fixed; z-index:1001; top:50%; left:50%; transform:translate(-50%,-50%) scale(.98); background:#fff; width:min(620px,92%); border-radius:12px; box-shadow:0 18px 48px rgba(0,0,0,.25); opacity:0; transition:opacity .2s ease, transform .2s ease; }
              .modal-header{ display:flex; align-items:center; justify-content:space-between; padding:12px 14px; border-bottom:1px solid #eef2f7; }
              .modal-body{ padding:14px; }
              .modal-close{ background:transparent; border:0; font-size:18px; line-height:1; cursor:pointer; color:#334155; }
              .modal-overlay.is-open{ opacity:1; }
              .modal.is-open{ opacity:1; transform:translate(-50%,-50%) scale(1); }

              /* Apply form inside modal */
              #applyModal .form-grid{ display:grid; gap:10px; }
              #applyModal .form-row{ display:grid; grid-template-columns:120px 1fr; gap:10px; align-items:center; }
              #applyModal .form-row-agree{ grid-template-columns:1fr; }
              #applyModal .form-row label{ font-size:14px; color:#334155; }
              #applyModal .form-row input[type="text"],
              #applyModal .form-row input[type="tel"],
              #applyModal .form-row input[type="number"]{ border:1px solid #e5e7eb; border-radius:10px; padding:10px 12px; }
              #applyModal .form-actions{ display:flex; justify-content:flex-end; }

              /* Thumb carousel */
              .thumb-carousel{position:relative}
              .thumb-track{display:flex;transition:transform .3s ease}
              .thumb-slide{min-width:100%;border-radius:8px;overflow:hidden}
              .thumb-nav{position:absolute;top:50%;transform:translateY(-50%);width:34px;height:34px;border-radius:999px;border:1px solid #e5e7eb;background:#fff;color:#374151;display:flex;align-items:center;justify-content:center;cursor:pointer}
              .thumb-prev{left:8px}
              .thumb-next{right:8px}
            </style>

            <div class="view_head">
              <h2 id="v_title" class="view_title">상세보기</h2>
              <div id="v_meta" class="view_meta"></div>
            </div>
            <div class="view_contents">
              <div class="view-thumb-box">
                <div id="v_thumb" class="view_thumb" aria-hidden="true"></div>
              </div>
              <div class="view-content-box">
                <ul id="v_details"></ul>
              </div>  
            </div>
            <div id="v_summary" class="view_summary"></div>
            <div id="v_desc" class="view_desc"></div>

            <div class="view_bottom">
              <div>
                <a id="btnList" class="btn" href="<?php echo url('/reservation/group/index.php'); ?>">목록</a>
              </div>
              <div>
                <button id="btnApplyOpen" class="btn btn-primary" style="display:none;">신청하기</button>
              </div>
            </div>

            <!-- Apply Modal -->
            <div id="applyModalOverlay" class="modal-overlay" hidden></div>
            <div id="applyModal" class="modal" role="dialog" aria-modal="true" aria-labelledby="applyModalTitle" hidden>
              <div class="modal-header">
                <h3 id="applyModalTitle">신청하기</h3>
                <button type="button" class="modal-close" id="applyModalClose" aria-label="닫기">✕</button>
              </div>
              <div class="modal-body">
                <form id="applyForm" class="form-grid" enctype="application/x-www-form-urlencoded">
                  <input type="hidden" id="applyProgramId" value="">
                  <div class="form-row"><label>회차 선택</label>
                    <select id="applyRound" required>
                      <option value="">회차를 선택하세요</option>
                    </select>
                  </div>
                  <div class="form-row"><label>신청자명</label><input id="applyName" type="text" required></div>
                  <div class="form-row"><label>전화번호</label><input id="applyPhone" type="tel" placeholder="예: 010-1234-5678" required></div>
                  <div class="form-row"><label>참여 인원</label><input id="applyPeople" type="number" min="1" value="1" required></div>
                  <div class="form-row form-row-agree"><label><input id="applyAgree" type="checkbox"> 개인정보 수집·이용에 동의합니다</label></div>
                  <div class="form-actions"><button id="applySubmit" type="submit" class="btn btn-primary">신청하기</button></div>
                  <div id="applyMsg" class="form-message" style="margin-top:8px;"></div>
                </form>
              </div>
            </div>
           </main>
        </div>
      </div>
    </div>        
            <script>
            // 스키마 보장 (최초 1회, 실패 무시)
            try { fetch('/admin/api/edu/ensure_schema.php', { credentials:'same-origin' }); } catch(e){}

            function fmtDate(dt){ if(!dt) return ''; try{ const d=new Date(dt.replace(' ','T')); return d.toISOString().slice(0,10).replace(/-/g,'.'); }catch(e){ return dt; } }
            function formatPeriod(a,b){ if(!a&&!b) return '-'; return (fmtDate(a)||'-')+' ~ '+(fmtDate(b)||'-'); }

            // Apply modal controls
            const applyOverlay = document.getElementById('applyModalOverlay');
            const applyModal = document.getElementById('applyModal');
            const applyClose = document.getElementById('applyModalClose');
            const btnApplyOpenRef = document.getElementById('btnApplyOpen');
            function openApply(){ if(applyOverlay&&applyModal){ applyOverlay.hidden=false; applyModal.hidden=false; requestAnimationFrame(()=>{ applyOverlay.classList.add('is-open'); applyModal.classList.add('is-open'); }); } }
            function closeApply(){ if(applyOverlay&&applyModal){ applyOverlay.classList.remove('is-open'); applyModal.classList.remove('is-open'); setTimeout(()=>{ if(applyOverlay) applyOverlay.hidden=true; if(applyModal) applyModal.hidden=true; }, 180); } }
            if (applyOverlay) applyOverlay.addEventListener('click', closeApply);
            if (applyClose) applyClose.addEventListener('click', closeApply);

            (async function(){
              const params = new URLSearchParams(location.search);
              const id = parseInt(params.get('id')||'0',10);
              if(!id){ document.getElementById('v_title').textContent='잘못된 접근입니다.'; return; }
              try{
                const r = await fetch('/admin/api/edu/get.php?id='+encodeURIComponent(id), { credentials:'same-origin' });
                const j = await r.json();
                const it = j.item;
                document.getElementById('v_title').textContent = it.title || '상세보기';
                const meta = [];
                if (it.place) meta.push('장소: '+(it.place));
                meta.push('운영기간: '+formatPeriod(it.run_start, it.run_end));
                document.getElementById('v_meta').textContent = meta.join(' · ');

                // Build images list for carousel
                let imgs = [];
                if (Array.isArray(it.images)) imgs = it.images;
                else if (it.image_list){ try { const a=JSON.parse(it.image_list); if(Array.isArray(a)) imgs=a; } catch(e){ imgs = String(it.image_list).split(',').map(s=>s.trim()); } }
                else if (it.image_urls){ try { const a=JSON.parse(it.image_urls); if(Array.isArray(a)) imgs=a; } catch(e){ imgs = String(it.image_urls).split(',').map(s=>s.trim()); } }
                const fallback = it.thumbnail_url || it.image_url || '';
                if (!imgs || imgs.length===0){ if (fallback) imgs=[fallback]; }
                imgs = (imgs||[]).filter(Boolean);

                const thumbBox = document.getElementById('v_thumb');
                if (imgs.length <= 1){
                  thumbBox.innerHTML = imgs[0] ? `<img src="${imgs[0]}" alt="이미지">` : '';
                } else {
                  const slides = imgs.map(u=>`<div class="thumb-slide"><img src="${u}" alt="이미지"></div>`).join('');
                  thumbBox.innerHTML = `<div class="thumb-carousel"><div class="thumb-track">${slides}</div><button type="button" class="thumb-nav thumb-prev" aria-label="이전">‹</button><button type="button" class="thumb-nav thumb-next" aria-label="다음">›</button></div>`;
                  const track = thumbBox.querySelector('.thumb-track');
                  const prev = thumbBox.querySelector('.thumb-prev');
                  const next = thumbBox.querySelector('.thumb-next');
                  let idx = 0; const max = imgs.length;
                  function update(){ track.style.transform = `translateX(${-100*idx}%)`; }
                  prev.addEventListener('click', ()=>{ idx = (idx-1+max)%max; update(); });
                  next.addEventListener('click', ()=>{ idx = (idx+1)%max; update(); });
                }

                // Details list from DB
                const details = [];
                const add = (label, value)=>{ if(value!==undefined && value!==null && String(value).trim()!==''){ details.push({label, value}); } };
                add('식물명', it.title);
                add('학명', it.scientific_name || '');
                add('영문명', it.english_name || '');
                add('용도', it.usage || '');
                add('원산지', it.origin || '');
                add('장소', it.place || '');
                add('정원', (it.capacity? (it.capacity+'명') : ''));
                const period = formatPeriod(it.run_start, it.run_end); if (period && period !== ' - ') add('운영기간', period);
                const applyP = formatPeriod(it.apply_start, it.apply_end); if (applyP && applyP !== ' - ') add('신청기간', applyP);
                const vlist = document.getElementById('v_details');
                vlist.innerHTML = details.map(d=>`<li><span class="labels">${d.label}</span><span class="values">${d.value}</span></li>`).join('');

                document.getElementById('v_summary').textContent = it.summary || '';
                document.getElementById('v_desc').innerHTML = it.description || '';

                // 회차 목록 불러오기 및 신청 폼 상태 세팅
                const btn = document.getElementById('applySubmit');
                const msg = document.getElementById('applyMsg');
                const btnOpen = document.getElementById('btnApplyOpen');
                const pid = document.getElementById('applyProgramId');
                if (pid) pid.value = it.id;
                // 회차 목록 채우기
                let hasOpenRounds = false;
                try {
                  const rr = await fetch('/admin/api/edu/rounds_list.php?program_id='+encodeURIComponent(it.id), { credentials:'same-origin' });
                  const rj = await rr.json();
                  const sel = document.getElementById('applyRound');
                  if (sel) {
                    const items = (rj && rj.success && Array.isArray(rj.items)) ? rj.items : [];
                    const fmt = t=> t ? (String(t).split(':')[0]+':00') : '';
                    const options = items.map(x=>{
                      const label = `${fmt(x.round_start)} ~ ${fmt(x.round_end)}` + (x.capacity?` (정원 ${x.capacity})`:``);
                      const disabled = (x.status && x.status !== 'open') ? ' disabled' : '';
                      if (x.status === 'open') hasOpenRounds = true;
                      return `<option value="${x.id}"${disabled}>${label}${x.status && x.status!=='open' ? ` - ${x.status}`: ''}</option>`;
                    }).join('');
                    sel.innerHTML = `<option value="">회차를 선택하세요</option>` + options;
                  }
                } catch(e) {}

                const now = new Date();
                const as = it.apply_start ? new Date(it.apply_start.replace(' ','T')) : null;
                const ae = it.apply_end ? new Date(it.apply_end.replace(' ','T')) : null;
                let open = true;
                if (as && now < as) open = false;
                if (ae && now > ae) open = false;
                if (open && hasOpenRounds){
                  if (btnOpen) { btnOpen.style.display='inline-block'; btnOpen.addEventListener('click', openApply, { once:false }); }
                  if (msg) { msg.textContent=''; }
                  if (btn) btn.disabled = false;
                } else {
                  if (btnOpen) btnOpen.style.display='none';
                  if (btn) btn.disabled = true;
                  // 안내 메시지는 모달 내부 요소이므로, 버튼이 숨겨질 때는 표시하지 않음
                }
              } catch(e){
                document.getElementById('v_title').textContent='불러오는 중 오류가 발생했습니다.';
              }
            })();

              document.addEventListener('DOMContentLoaded', function(){
                const form = document.getElementById('applyForm');
                if (!form) return;
                form.addEventListener('submit', async function(e){
                e.preventDefault();
                const program_id = document.getElementById('applyProgramId').value;
                const round_id = document.getElementById('applyRound').value;
                const name = document.getElementById('applyName').value.trim();
                const phone = document.getElementById('applyPhone').value.trim();
                const people = parseInt(document.getElementById('applyPeople').value||'1',10);
                const agree = document.getElementById('applyAgree').checked;
                const msg = document.getElementById('applyMsg');
                if(!round_id){ msg.style.color='var(--danger-color)'; msg.textContent='회차를 선택하세요.'; return; }
                if(!name||!phone||people<=0){ msg.style.color='var(--danger-color)'; msg.textContent='필수 항목을 입력하세요.'; return; }
                if(!agree){ msg.style.color='var(--danger-color)'; msg.textContent='개인정보 수집·이용에 동의해 주세요.'; return; }
                try{
                  const r = await fetch('/admin/api/edu/apply_create.php', { method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({ program_id, round_id, name, phone, people_count: people }) });
                  const j = await r.json();
                  if(j&&j.success){
                    // 성공 안내 후 모달 닫기
                    try { alert('신청이 접수되었습니다.'); } catch(e){}
                    form.reset();
                    closeApply();
                  }
                  else { msg.style.color='var(--danger-color)'; msg.textContent=(j&&j.error)||'신청 중 오류가 발생했습니다.'; }
                }catch(err){ msg.style.color='var(--danger-color)'; msg.textContent='서버 오류가 발생했습니다.'; }
                });
              });
            </script>

          
<?php
// 컨텐츠 버퍼 가져오기
$content = ob_get_clean();

// 레이아웃 포함 (공통 헤더/푸터 + $content)
include __DIR__ . '/../../layouts/layout.php';
?>
