<?php
require_once '../../includes/config.php';
require_once __DIR__ . '/../../config/Database.php';
include_once __DIR__ . '/../../includes/header.php';
include_once __DIR__ . '/../../includes/page-hero.php';
// 컨텐츠 버퍼링 시작
ob_start();

// Prev/Next navigation (based on plants.id)
$__currId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$__prevId = null; $__nextId = null;
try {
    if ($__currId > 0) {
        $pdo = Database::getInstance()->getConnection();
        // previous (newer in DESC list): closest higher id
        $stp = $pdo->prepare('SELECT id FROM plants WHERE id > ? ORDER BY id ASC LIMIT 1');
        $stp->execute([$__currId]);
        $__prevId = $stp->fetchColumn() ?: null;
        // next (older in DESC list): closest lower id
        $stn = $pdo->prepare('SELECT id FROM plants WHERE id < ? ORDER BY id DESC LIMIT 1');
        $stn->execute([$__currId]);
        $__nextId = $stn->fetchColumn() ?: null;
    }
} catch (Throwable $e) { $__prevId = $__prevId ?? null; $__nextId = $__nextId ?? null; }
?>
<div class="content-section">
    <div class="container">
        <div class="content-grid">
            <main class="main-content">
              <style>
                .plant_view_header{border-bottom:1px solid #e5e7eb;padding-bottom:12px;margin-bottom:16px}
                .plant_title{margin:0 0 6px;font-size:22px;font-weight:700}
                .plant_meta{color:#6b7280;font-size:13px;display:flex;gap:10px;flex-wrap:wrap}
                .plant_gallery{display:grid;gap:10px;grid-template-columns:repeat(1,minmax(0,1fr))}
                @media(min-width:768px){.plant_gallery{grid-template-columns:repeat(3,minmax(0,1fr))}}
                .plant_gallery img{width:100%;height:220px;object-fit:cover;border-radius:8px;background:#f3f4f6}
                .plant_section{margin-top:18px}
                .tag{display:inline-block;margin-right:6px;color:#2563eb}
                /* nav */
                .post-nav{display:flex;gap:8px;justify-content:center;margin-top:20px}
                .post-nav .btn{display:inline-block;padding:8px 12px;border:1px solid #e5e7eb;border-radius:8px;text-decoration:none;color:#111827;background:#fff}
                .post-nav .btn:hover{background:#111827;color:#fff;border-color:#111827}
                .post-nav .btn.disabled{opacity:.5;pointer-events:none}
              </style>

              <div class="plant_view_header">
                <h2 id="p_title" class="plant_title">식물 상세</h2>
                <div id="p_meta" class="plant_meta"></div>
              </div>
              <div class="plant_section">
                <div id="p_gallery" class="plant_gallery"></div>
              </div>
              <div id="p_feature" class="plant_section"></div>
              <div id="p_tags" class="plant_section"></div>

              <script>
              // 스키마 보장 (최초 1회, 실패 무시)
              try { fetch('/admin/api/plants/ensure_schema.php', { credentials:'same-origin' }); } catch(e){}
              function escapeHtml(s){ if(s==null) return ''; return String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;'}[c])); }
              (async function(){
                const id = parseInt(new URLSearchParams(location.search).get('id')||'0', 10);
                if(!id){ document.getElementById('p_title').textContent='잘못된 접근입니다.'; return; }
                try{
                  const r = await fetch('/admin/api/plants/get.php?id='+encodeURIComponent(id), { credentials:'same-origin' });
                  const j = await r.json();
                  if(!(j&&j.success&&j.item)) throw new Error('불러오기 실패');
                  const it = j.item; const photos = Array.isArray(j.photos)?j.photos:[]; const tags = Array.isArray(j.tags)?j.tags:[];
                  document.getElementById('p_title').textContent = it.korean_name || '식물 상세';
                  const meta = [];
                  if(it.scientific_name) meta.push('학명: '+escapeHtml(it.scientific_name));
                  if(it.english_name) meta.push('영문명: '+escapeHtml(it.english_name));
                  if(it.origin) meta.push('원산지: '+escapeHtml(it.origin));
                  document.getElementById('p_meta').textContent = meta.join(' · ');
                  const gal = document.getElementById('p_gallery');
                  const list = photos.length? photos : (it.thumb_url? [{file_url: it.thumb_url}] : []);
                  gal.innerHTML = list.map(p=>`<img src="${p.file_url}" alt="photo">`).join('');
                  document.getElementById('p_feature').innerHTML = it.feature ? '<h3>특징</h3><div class="prose">'+it.feature+'</div>' : '';
                  document.getElementById('p_tags').innerHTML = tags.length? ('<div>'+tags.map(t=>`<span class="tag">#${escapeHtml(t)}</span>`).join(' ')+'</div>') : '';
                }catch(e){ document.getElementById('p_title').textContent='불러오는 중 오류가 발생했습니다.'; }
              })();
              </script>
              
              <div class="post-nav">
                <?php if ($__prevId): ?>
                  <a class="btn prev" href="<?php echo url('/plants/introduction/view.php'); ?>?id=<?php echo (int)$__prevId; ?>">‹ 이전</a>
                <?php else: ?>
                  <span class="btn prev disabled">‹ 이전</span>
                <?php endif; ?>
                <a class="btn list" href="<?php echo url('/plants/introduction/index.php'); ?>">목록</a>
                <?php if ($__nextId): ?>
                  <a class="btn next" href="<?php echo url('/plants/introduction/view.php'); ?>?id=<?php echo (int)$__nextId; ?>">다음 ›</a>
                <?php else: ?>
                  <span class="btn next disabled">다음 ›</span>
                <?php endif; ?>
              </div>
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
