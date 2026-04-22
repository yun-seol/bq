<?php
require_once '../../includes/config.php';
include_once __DIR__ . '/../../includes/header.php';
include_once __DIR__ . '/../../includes/page-hero.php';
// 컨텐츠 버퍼링 시작
ob_start();
?>
<style>
              .view_head{border-bottom:1px solid #e5e7eb;padding-bottom:12px;margin-bottom:16px}
              .view_title{margin:0 0 6px;font-size:22px;font-weight:700}
              .view_meta{color:#6b7280;font-size:13px;display:flex;gap:10px;flex-wrap:wrap}
              .view_thumb{background:#f3f4f6;aspect-ratio:16/9;border-radius:8px;overflow:hidden;margin:12px 0}
              .view_thumb img{width:100%;height:100%;object-fit:cover;display:block}
              .view_summary{margin:8px 0;color:#374151}
              .view_desc{margin-top:16px}
              .view_bottom{display:flex;justify-content:space-between;gap:8px;margin-top:20px}
              .btn{display:inline-block;border:1px solid #e5e7eb;background:#fff;padding:8px 12px;border-radius:6px;text-decoration:none;color:#111827}
              .btn-primary{background:#111827;color:#fff;border-color:#111827}
            </style>
<div class="content-section" id="gallery-view">
    <div class="container">
        <div class="content-grid">
            <main class="main-content">
            

            <div class="view_head">
              <h2 id="v_title" class="view_title">상세보기</h2>
              <div id="v_meta" class="view_meta"></div>
            </div>
            <div class="view_contents">
              <div id="v_thumb" class="view_thumb" aria-hidden="true"></div>
              <div id="v_summary" class="view_summary"></div>
              <div id="v_desc" class="view_desc"></div>
              <div class="view_attach" style="margin-top:16px">
                <style>
                  .gallery-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
                  @media(min-width:768px){.gallery-grid{grid-template-columns:repeat(4,minmax(0,1fr))}}
                  .gallery-grid a{display:block;border-radius:8px;overflow:hidden;background:#f3f4f6}
                  .gallery-grid img{width:100%;height:150px;object-fit:cover;display:block}
                  .file-list{list-style:none;padding:0;margin:10px 0 0}
                  .file-list li{display:flex;justify-content:space-between;gap:8px;padding:8px 10px;border:1px solid #e5e7eb;border-radius:6px;margin-top:6px;background:#fff}
                  .file-list a{color:#1f2937;text-decoration:none}
                  .file-size{color:#6b7280;font-size:12px;white-space:nowrap}
                </style>
                <div id="attachSection" style="display:none">
                  <h3 style="margin:16px 0 8px;">첨부 이미지</h3>
                  <div id="v_gallery" class="gallery-grid"></div>
                  <h3 style="margin:16px 0 8px;">첨부 파일</h3>
                  <ul id="v_files" class="file-list"></ul>
                </div>
              </div>
              <!-- Lightbox Overlay -->
              <div id="lb" style="display:none">
                <style>
                  #lb{position:fixed;inset:0;z-index:1000}
                  #lb .lb-overlay{position:absolute;inset:0;background:rgba(0,0,0,.8)}
                  #lb .lb-wrap{position:relative;max-width:90vw;max-height:90vh;margin:5vh auto;display:flex;align-items:center;justify-content:center}
                  #lb img{max-width:90vw;max-height:80vh;border-radius:8px;box-shadow:0 8px 24px rgba(0,0,0,.4)}
                  #lb .lb-close,#lb .lb-prev,#lb .lb-next{position:absolute;top:8px;border:0;background:rgba(17,24,39,.8);color:#fff;width:36px;height:36px;border-radius:9999px;cursor:pointer}
                  #lb .lb-close{right:8px}
                  #lb .lb-prev,#lb .lb-next{top:50%;transform:translateY(-50%)}
                  #lb .lb-prev{left:8px}
                  #lb .lb-next{right:56px}
                  #lb .lb-caption{position:absolute;bottom:-32px;left:0;right:0;text-align:center;color:#e5e7eb;font-size:13px}
                </style>
                <div class="lb-overlay"></div>
                <div class="lb-wrap">
                  <button class="lb-close" aria-label="닫기">×</button>
                  <button class="lb-prev" aria-label="이전">‹</button>
                  <img id="lb-img" src="" alt="">
                  <button class="lb-next" aria-label="다음">›</button>
                  <div id="lb-caption" class="lb-caption"></div>
                </div>
              </div>
            </div>
            <div class="view_bottom">
              <div>
                <a id="btnList" class="btn" href="<?php echo url('/plants/care/index.php'); ?>">목록</a>
              </div>
            </div>

            <script>
            // 스키마 보장 (최초 1회, 실패 무시): botanical_gardening_* 보드 테이블 생성
            try {
              fetch('/admin/api/boards/index.php', {
                method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
                body:'action=create_schema&table=botanical_gardening', credentials:'same-origin'
              });
            } catch(e){}

            function escapeHtml(s){ if(s==null) return ''; return String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;'}[c])); }
            function fmtDate(dt){ if(!dt) return ''; try{ const d=new Date(String(dt).replace(' ','T')); return d.toISOString().slice(0,10).replace(/-/g,'.'); }catch(e){ return dt; } }

            (async function(){
              const id = parseInt(new URLSearchParams(location.search).get('id')||'0',10);
              if(!id){ document.getElementById('v_title').textContent='잘못된 접근입니다.'; return; }
              try{
                const r = await fetch('/api/care/get_one.php?t=gardening&id='+id, { credentials:'same-origin' });
                const j = await r.json();
                if(!(j&&j.success&&j.data)) throw new Error('불러오기 실패');
                const d = j.data;
                document.getElementById('v_title').textContent = d.title || '상세보기';
                const meta = [];
                if (d.username) meta.push('작성자: '+escapeHtml(d.username));
                if (d.created_at) meta.push('작성일: '+fmtDate(d.created_at));
                document.getElementById('v_meta').textContent = meta.join(' · ');
                document.getElementById('v_desc').innerHTML = d.content || '';

                // 첨부 로드
                loadAttachments(id);
              }catch(e){
                document.getElementById('v_title').textContent='불러오는 중 오류가 발생했습니다.';
              }
            })();

            function formatBytes(bytes){
              bytes = parseInt(bytes||0,10); 
              if(isNaN(bytes)||bytes<=0) return '';
              const units=['B','KB','MB','GB']; 
              let i=0; 
              let v=bytes; 
              while(v>=1024&&i<units.length-1){v/=1024;i++;}
              return v.toFixed(v<10&&i>0?1:0)+' '+units[i];
            }

            async function loadAttachments(id){
              try{
                const r = await fetch('/api/care/files.php?t=gardening&id='+id, { credentials:'same-origin' });
                const j = await r.json();
                if(!(j&&j.success)) return;
                const imgs = Array.isArray(j.images)?j.images:[];
                const files = Array.isArray(j.files)?j.files:[];
                const sec = document.getElementById('attachSection');
                if (!imgs.length && !files.length) return;
                sec.style.display = 'block';
                const g = document.getElementById('v_gallery');
                g.innerHTML = imgs.map(im=>{
                  const thumb = im.thumbnail_path || im.file_path;
                  const href = im.file_path;
                  const alt = im.original_name || 'image';
                  return `<a href="${href}" data-caption="${(im.original_name||'').replace(/\"/g,'&quot;')}" class="lb-link"><img src="${thumb}" alt="${alt}"></a>`;
                }).join('');
                // 썸네일 영역 구성 (첫 이미지 표시)
                if (imgs.length > 0){
                  const first = imgs[0];
                  const thumb = first.thumbnail_path || first.file_path;
                  const vthumb = document.getElementById('v_thumb');
                  if (vthumb){ vthumb.innerHTML = `<img src="${thumb}" alt="thumb">`; vthumb.setAttribute('aria-hidden','false'); }
                }
                const fl = document.getElementById('v_files');
                fl.innerHTML = files.map(f=>{
                  const size = formatBytes(f.file_size);
                  const name = f.original_name || (f.file_path||'').split('/').pop();
                  return `<li><a href="${f.file_path}" target="_blank" rel="noopener">${name}</a><span class="file-size">${size}</span></li>`;
                }).join('');

                bindLightbox();
              }catch(e){/* ignore */}
            }

            function bindLightbox(){
              const lb = document.getElementById('lb');
              const lbImg = document.getElementById('lb-img');
              const lbCap = document.getElementById('lb-caption');
              const links = Array.from(document.querySelectorAll('.lb-link'));
              let idx = 0;
              
              function show(i){
                if(i<0||i>=links.length) return;
                idx = i;
                const link = links[idx];
                lbImg.src = link.href;
                lbCap.textContent = link.dataset.caption || '';
                lb.style.display = 'block';
              }
              
              function hide(){
                lb.style.display = 'none';
              }
              
              links.forEach((link, i)=>{
                link.addEventListener('click', (e)=>{
                  e.preventDefault();
                  show(i);
                });
              });
              
              lb.querySelector('.lb-close').addEventListener('click', hide);
              lb.querySelector('.lb-overlay').addEventListener('click', hide);
              lb.querySelector('.lb-prev').addEventListener('click', ()=>show(idx-1));
              lb.querySelector('.lb-next').addEventListener('click', ()=>show(idx+1));
              
              document.addEventListener('keydown', (e)=>{
                if (lb.style.display!=='block') return;
                if (e.key==='Escape') hide();
                else if (e.key==='ArrowLeft') show(idx-1);
                else if (e.key==='ArrowRight') show(idx+1);
              });
            }
            </script>
    </main>
    </div>
    </div>
    </div>
<?php
    

// 컨텐츠 버퍼 가져오기
$content = ob_get_clean();
include __DIR__ . '/../../layouts/layout.php';
?>
