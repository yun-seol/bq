<?php
require_once '../../includes/config.php';
include_once __DIR__ . '/../../includes/header.php';
include_once __DIR__ . '/../../includes/page-hero.php';
// 컨텐츠 버퍼링 시작
ob_start();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
?>

<div class="container" id="boards-view-content">
  <div class="page-header">
    <h1 class="page-title">공지사항 상세</h1>
    <p class="page-subtitle">식물원 소식을 확인하세요.</p>
  </div>

  <?php if ($id <= 0): ?>
    <div class="empty-state" style="padding:24px; border:1px dashed #e5e7eb; border-radius:8px; background:#fafafa; color:#64748b;">
      <p style="margin:0 0 6px 0;">잘못된 접근입니다.</p>
      <small>목록으로 돌아가세요.</small>
      <div style="margin-top:10px;"><a class="btn" href="<?php echo url('/notice/announcement/'); ?>" style="padding:8px 12px; border:1px solid #e5e7eb; border-radius:6px; background:#f3f4f6;">목록</a></div>
    </div>
  <?php else: ?>
    <article class="notice-article">
      <header class="article-header">
        <div class="article-category">공고</div>
        <h1 id="post-title" class="article-title">공지사항 #<?php echo $id; ?></h1>
        <div id="post-meta" class="article-meta">작성자: - · 조회수: - · 게시일: -</div>
      </header>
      <div id="post-content" class="article-content">
        <p>불러오는 중...</p>
      </div>
      <section id="post-images" class="related-articles" style="display:none;">
        <h3>이미지</h3>
        <div id="post-images-grid" class="related-list"></div>
      </section>
      <section id="post-attachments" style="display:none;">
        <h3>첨부파일</h3>
        <ul id="post-attachments-list"></ul>
      </section>
      <div class="article-footer" style="display:flex; justify-content:flex-end;">
        <a class="btn btn-outline" href="<?php echo url('/notice/announcement/'); ?>">목록</a>
      </div>
      <nav id="boards-view-pagination" class="view-pagination" style="display:none;"></nav>
    </article>
  <?php endif; ?>
</div>

<?php if ($id > 0): ?>
<script>
  (function(){
    const id = <?php echo (int)$id; ?>;
    const titleEl = document.getElementById('post-title');
    const metaEl = document.getElementById('post-meta');
    const contentEl = document.getElementById('post-content');
    const imagesWrap = document.getElementById('post-images');
    const imagesGrid = document.getElementById('post-images-grid');
    const attachWrap = document.getElementById('post-attachments');
    const attachList = document.getElementById('post-attachments-list');
    function fmtDate(dt){
      if (!dt) return '';
      try { const d = new Date(dt.replace(' ', 'T')); return d.toISOString().slice(0,10).replace(/-/g,'.'); } catch(e){ return dt; }
    }
    const t = (new URLSearchParams(location.search)).get('t') || 'announcement';
    const apiUrl = '<?php echo url('/api/notice/get_one.php'); ?>?id=' + encodeURIComponent(id) + '&t=' + encodeURIComponent(t) + '&table=<?php echo BOARD_TABLE_ANNOUNCEMENT; ?>';
    console.log('API 호출:', apiUrl);
    fetch(apiUrl, { credentials: 'same-origin' })
      .then(r => {
        console.log('응답 상태:', r.status);
        return r.json();
      })
      .then(json => {
        console.log('응답 데이터:', json);
        if (!json || !json.success) throw new Error(json?.message || '로드 실패');
        const d = json.data || {};
        titleEl.textContent = d.title || titleEl.textContent;
        metaEl.textContent = `작성자: ${d.username || '관리자'} · 조회수: ${(d.views||0).toLocaleString?.() || (d.views||0)} · 게시일: ${fmtDate(d.created_at)}`;
        contentEl.innerHTML = d.content || '';

        // 이미지 렌더링
        const imgs = Array.isArray(d.images) ? d.images : [];
        if (imgs.length > 0) {
          imagesGrid.innerHTML = imgs.map(it => {
            const u = it.url || '';
            const n = it.name || '';
            return `
              <div class="related-item">
                <a href="${u}" target="_blank" rel="noopener">
                  <img src="${u}" alt="${n}" loading="lazy" decoding="async" />
                </a>
              </div>
            `;
          }).join('');
          imagesWrap.style.display = '';
        } else {
          imagesWrap.style.display = 'none';
        }

        // 첨부파일 렌더링
        const files = Array.isArray(d.attachments) ? d.attachments : [];
        const fmtSize = (s) => {
          if (!s && s !== 0) return '';
          const b = Number(s);
          if (!isFinite(b) || b < 0) return '';
          if (b < 1024) return b + ' B';
          const kb = b/1024; if (kb < 1024) return kb.toFixed(1) + ' KB';
          const mb = kb/1024; if (mb < 1024) return mb.toFixed(1) + ' MB';
          const gb = mb/1024; return gb.toFixed(1) + ' GB';
        };
        if (files.length > 0) {
          attachList.innerHTML = files.map(f => {
            const u = f.url || '';
            const n = f.name || '';
            const sz = fmtSize(f.size);
            return `
              <li>
                <a href="${u}" download target="_blank" rel="noopener">
                  <span>📎</span>
                  <span>${n}</span>
                  <span>${sz}</span>
                </a>
              </li>
            `;
          }).join('');
          attachWrap.style.display = '';
        } else {
          attachWrap.style.display = 'none';
        }
      })
      .catch(err => {
        contentEl.innerHTML = '<div style="padding:20px;background:#fee;border:1px solid #fcc;border-radius:8px;"><p style="color:#c00;font-weight:600;">상세를 불러오지 못했습니다.</p><p style="color:#666;font-size:14px;margin-top:8px;">오류: ' + err.message + '</p></div>';
        console.error('API 오류:', err);
      });
  })();
</script>
<?php endif; ?>

<?php
// 컨텐츠 버퍼 가져오기
$content = ob_get_clean();

// 레이아웃 포함 (공통 헤더/푸터 + $content)
include __DIR__ . '/../../layouts/layout.php';
?>
