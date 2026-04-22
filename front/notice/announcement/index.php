<?php
require_once '../../includes/config.php';
include_once __DIR__ . '/../../includes/header.php';
include_once __DIR__ . '/../../includes/page-hero.php';
// 컨텐츠 버퍼링 시작
ob_start();
?>
<div class="board-header" id="boards-header">
  <div class="container">
    <h1 class="board-title">공고</h1>
    <p class="board-subtitle">식물원의 최신 안내와 공고를 확인하세요</p>
    <div class="board-tabs">
      <a class="board-tab" href="<?php echo url('/notice/news/'); ?>">소식</a>
      <a class="board-tab is-active" href="<?php echo url('/notice/announcement/'); ?>">공고</a>
    </div>
  </div>
  </div>

<div class="container" id="boards-search-contaier">
  <div class="board-actions">
    <form class="search-form" method="GET">
      <select class="search-select" name="search_type">
        <option value="title">제목</option>
        <option value="content">내용</option>
        <option value="title_content">제목+내용</option>
      </select>
      <input type="text" class="search-input" name="q" placeholder="검색어를 입력하세요">
      <button type="submit" class="btn-search">검색</button>
    </form>
  </div>

  <div class="board-wrap" id="boards-list-content">
    <table class="board-table">
      <thead>
        <tr>
          <th class="board-col-no">번호</th>
          <th class="board-col-title">제목</th>
          <th class="board-col-writer">작성자</th>
          <th class="board-col-views">조회수</th>
          <th class="board-col-date">작성일</th>
        </tr>
      </thead>
      <tbody id="board-body"></tbody>
    </table>
  </div>

  <!-- Pagination -->
  <div id="boards-list-pagination" class="pagination"></div>
</div>

<script>
  (function(){
    const tbody = document.getElementById('board-body');
    const pagEl = document.getElementById('boards-list-pagination');
    const params = new URLSearchParams(window.location.search);
    const page = parseInt(params.get('page') || '1', 10);
    const perPage = parseInt(params.get('per_page') || '10', 10);
    const q = params.get('q') || '';
    const search_type = params.get('search_type') || 'title';

    function fmtDate(dt){
      if (!dt) return '';
      try { const d = new Date(dt.replace(' ', 'T')); return d.toISOString().slice(0,10).replace(/-/g,'.'); } catch(e){ return dt; }
    }

    function renderRows(items){
      tbody.innerHTML = items.map(it => {
        const no = it.is_notice ? '공지' : (it.id ?? '');
        const badge = it.is_notice ? '<span class="board-badge-important">중요</span>' : '';
        const href = '<?php echo url('/notice/announcement/view.php'); ?>' + '?id=' + encodeURIComponent(it.id) + '&t=announcement';
        const views = ((it.views ?? it.view_count) || 0);
        return `
          <tr class="${it.is_notice ? 'board-notice' : ''}">
            <td class="board-col-no">${no}</td>
            <td class="board-col-title"><a class="board-title-link" href="${href}">${it.title || ''}</a> ${badge}</td>
            <td class="board-col-writer">${it.username || '관리자'}</td>
            <td class="board-col-views">${views.toLocaleString?.() || views}</td>
            <td class="board-col-date">${fmtDate(it.created_at)}</td>
          </tr>
        `;
      }).join('');
    }

    function renderPagination(total, current, per){
      const totalPages = Math.max(1, Math.ceil(total / per));
      if (totalPages <= 1) { pagEl.innerHTML=''; return; }
      let html = '';
      const makeLink = (p, label, active=false) => {
        const u = new URL(window.location.href);
        u.searchParams.set('page', p);
        u.searchParams.set('t', 'announcement');
        return `<a href="${u.toString()}" class="${active ? 'current' : ''}">${label}</a>`;
      };
      if (current > 1) html += makeLink(current-1, '‹');
      const pad = 2;
      const start = Math.max(1, current - pad);
      const end = Math.min(totalPages, current + pad);
      for (let i=start;i<=end;i++){ html += makeLink(i, String(i), i===current); }
      if (current < totalPages) html += makeLink(current+1, '›');
      pagEl.innerHTML = html;
    }

    function load(){
      const url = '<?php echo url('/api/announcement/list.php'); ?>'
        + `?t=announcement&page=${page}&per_page=${perPage}&q=${encodeURIComponent(q)}&search_type=${encodeURIComponent(search_type)}`
        + `&table=<?php echo BOARD_TABLE_ANNOUNCEMENT; ?>`;
      fetch(url, { credentials: 'same-origin' })
        .then(r => r.json())
        .then(json => {
          if (!json || !json.success) throw new Error('로드 실패');
          const items = json.data?.items || [];
          const pg = json.data?.pagination || { total: items.length, current_page: page, per_page: perPage };
          renderRows(items);
          renderPagination(pg.total || 0, pg.current_page || 1, pg.per_page || perPage);
        })
        .catch(err => {
          tbody.innerHTML = '<tr><td colspan="5" style="text-align:center; padding:16px; color:#64748b;">목록을 불러오지 못했습니다.</td></tr>';
          console.error(err);
        });
    }

    document.addEventListener('DOMContentLoaded', load);
  })();
</script>

<?php
// 컨텐츠 버퍼 가져오기
$content = ob_get_clean();

// 레이아웃 포함 (공통 헤더/푸터 + $content)
include __DIR__ . '/../../layouts/layout.php';
?>
