<?php
// Admin CMS Menu Tree (ported reference)
require_once __DIR__ . '/../../../config/cms_config.php';

$pdo = getCMSConnection();
$site_id = isset($_COOKIE['site_id']) ? (int)$_COOKIE['site_id'] : 0;

function fetchRootMenus($pdo, $site_id){
    $sql = "SELECT * FROM " . CMS_TABLE_MENUS . " WHERE (mn_parent = '' OR mn_parent IS NULL) AND mn_site = ? ORDER BY mn_rank ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$site_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function fetchLatestPage($pdo, $site_id, $code){
    if (!$code) return null;
    $sql = "SELECT page_status, page_date FROM " . CMS_TABLE_PAGES . " WHERE page_code = ? AND page_site = ? ORDER BY page_date DESC LIMIT 1";
    $st = $pdo->prepare($sql);
    $st->execute([$code, $site_id]);
    return $st->fetch(PDO::FETCH_ASSOC) ?: null;
}

function renderStatusBadges($menu, $pdo, $site_id){
    $badges = [];
    // Link/Content type
    if ((int)($menu['mn_type'] ?? 0) === 0) {
        $latest = fetchLatestPage($pdo, $site_id, $menu['mn_code'] ?? '');
        if ($latest) {
            $st = $latest['page_status'] ?? 'published';
            $lbl = ($st === 'draft') ? '컨텐츠(임시저장)' : '컨텐츠(게시됨)';
            $cls = ($st === 'draft') ? 'bg-amber-100 text-amber-700 border-amber-200' : 'bg-emerald-100 text-emerald-700 border-emerald-200';
            $badges[] = "<span class='inline-block text-[11px] px-2 py-0.5 rounded border {$cls}'>${lbl}</span>";
        } else {
            $badges[] = "<span class='inline-block text-[11px] px-2 py-0.5 rounded border bg-gray-100 text-gray-600 border-gray-200'>컨텐츠 없음</span>";
        }
    } else if ((int)($menu['mn_type'] ?? 0) === 2) {
        $u = trim($menu['mn_url'] ?? '');
        if ($u !== '') {
            $isExternal = (stripos($u, 'http://') === 0 || stripos($u, 'https://') === 0);
            $lbl = $isExternal ? '외부 링크' : '내부 URI';
            // 기본 링크 타입 배지
            $badges[] = "<span class='inline-block text-[11px] px-2 py-0.5 rounded border bg-sky-100 text-sky-700 border-sky-200'>{$lbl}</span>";
            // 실제 경로/URL 표시 배지
            $safeU = htmlspecialchars($u, ENT_QUOTES, 'UTF-8');
            $badges[] = "<span class='badge-mono'>{$safeU}</span>";
        } else {
            $badges[] = "<span class='inline-block text-[11px] px-2 py-0.5 rounded border bg-gray-100 text-gray-600 border-gray-200'>연결 없음</span>";
        }
    } else {
        $badges[] = "<span class='inline-block text-[11px] px-2 py-0.5 rounded border bg-gray-100 text-gray-600 border-gray-200'>미지정</span>";
    }
    // 노출 영역 표기
    $posStr = trim((string)($menu['mn_positions'] ?? ''));
    if ($posStr !== '') {
        $positions = array_filter(array_map('trim', explode(',', strtolower($posStr))));
        $map = [
            'gnb' => ['GNB', 'bg-fuchsia-100 text-fuchsia-700 border-fuchsia-200'],
            'footer' => ['FOOTER', 'bg-rose-100 text-rose-700 border-rose-200'],
            'lnb' => ['LNB', 'bg-teal-100 text-teal-700 border-teal-200'],
        ];
        foreach ($positions as $p) {
            if (isset($map[$p])) {
                [$t,$cls] = $map[$p];
                $badges[] = "<span class='inline-block text-[11px] px-2 py-0.5 rounded border {$cls}'>${t}</span>";
            }
        }
    }
    return implode(' ', $badges);
}

function fetchChildren($pdo, $site_id, $parent){
    $sql = "SELECT * FROM " . CMS_TABLE_MENUS . " WHERE mn_parent = ? AND mn_site = ? ORDER BY mn_rank ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$parent, $site_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function renderNode($menu, $pdo, $site_id, $visited = []){
    $code = trim((string)($menu['mn_code'] ?? ''));
    if ($code !== '') {
        if (in_array($code, $visited, true)) {
            // Cycle detected; stop rendering further to prevent infinite loop
            echo '<li class="menu-item"><div class="menu-row"><div class="menu-main">'
                . htmlspecialchars($menu['mn_name']) . ' <small class="menu-code">(' . htmlspecialchars($code) . ')</small>'
                . ' <span class="menu-badges"><span class="inline-block text-[11px] px-2 py-0.5 rounded border bg-red-100 text-red-700 border-red-200">순환감지</span></span>'
                . '</div></div></li>';
            return;
        }
        $visited[] = $code;
    }
    $children = fetchChildren($pdo, $site_id, $menu['mn_code']);
    ?>
    <li class="menu-item" data-id="<?= (int)$menu['mn_id'] ?>" data-code="<?= htmlspecialchars($menu['mn_code']) ?>" data-parent="<?= htmlspecialchars($menu['mn_parent']) ?>">
        <div class="menu-row">
            <div class="menu-main">
                <span class="menu-name"><?= htmlspecialchars($menu['mn_name']) ?></span>
                <small class="menu-code">(<?= htmlspecialchars($menu['mn_code']) ?>)</small>
                <span class="menu-badges"><?= renderStatusBadges($menu, $pdo, $site_id); ?></span>
            </div>
            <div class="menu-actions">
                <button type="button" class="btn btn-xs" onclick="adminMenu.openEditor('<?= htmlspecialchars($menu['mn_code']) ?>')">컨텐츠 편집</button>
                <?php if ((int)($menu['mn_type'] ?? 0) === 0): ?>
                <button type="button" class="btn btn-xs" onclick="adminMenu.deleteContent('<?= htmlspecialchars($menu['mn_code']) ?>')">컨텐츠 삭제</button>
                <?php endif; ?>
                <button type="button" class="btn btn-xs" onclick="adminMenu.linkDialog(<?= (int)$menu['mn_id'] ?>, '<?= htmlspecialchars($menu['mn_code']) ?>')">연결</button>
                <button type="button" class="btn btn-xs" onclick="adminMenu.addChildDialog('<?= htmlspecialchars($menu['mn_code']) ?>', <?= (int)$menu['mn_level'] + 1 ?>)">하위추가</button>
                <button type="button" class="btn btn-xs" onclick="adminMenu.edit(<?= (int)$menu['mn_id'] ?>)">설정</button>
                <button type="button" class="btn btn-xs btn-danger" onclick="adminMenu.remove(<?= (int)$menu['mn_id'] ?>)">삭제</button>
            </div>
        </div>
        <?php if ($children): ?>
        <ul class="submenu" data-parent="<?= htmlspecialchars($menu['mn_code']) ?>">
            <?php foreach ($children as $child) renderNode($child, $pdo, $site_id, $visited); ?>
        </ul>
        <?php endif; ?>
    </li>
    <?php
}

$roots = [];
try { $roots = fetchRootMenus($pdo, $site_id); } catch (Exception $e) { echo '<div class="text-red-600">메뉴를 불러오지 못했습니다.</div>'; }
?>

<link rel="stylesheet" href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
<style>
  .cms-tree { background:#fff; border:1px solid #e5e7eb; border-radius:6px; padding:12px; }
  .cms-tree ul { list-style:none; margin:0; padding-left:16px; }
  .cms-tree .menu-row { display:flex; align-items:center; justify-content:space-between; padding:6px 8px; border:1px solid #e5e7eb; border-radius:6px; margin:6px 0; background:#fff; }
  .cms-tree .menu-name { font-weight:600; }
  .cms-tree .menu-code { color:#94a3b8; margin-left:6px; }
  .cms-tree .btn { background:#f3f4f6; border:1px solid #e5e7eb; border-radius:4px; padding:2px 6px; font-size:12px; margin-left:4px; }
  .cms-tree .btn-danger { background:#fee2e2; border-color:#fecaca; color:#b91c1c; }
  .cms-tree .placeholder { background:#e0f2fe; border:2px dashed #7dd3fc; height:36px; margin:6px 0; border-radius:6px; }
  .badge-mono{font-family:ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace; font-size:11px; padding:2px 6px; border:1px solid #e5e7eb; border-radius:4px; background:#f9fafb; color:#334155}
</style>

<div class="cms-tree">
  <div class="mb-3 flex items-center gap-2">
    <input type="text" id="new_menu_name" class="border rounded px-2 py-1 text-sm" placeholder="메뉴 이름">
    <button class="btn" onclick="adminMenu.addRoot()">최상위 메뉴 추가</button>
    <button class="btn" onclick="adminMenu.saveOrder()">순서 저장</button>
  </div>
  <ul id="admin-menu-tree" class="menu-list">
    <?php foreach ($roots as $m) renderNode($m, $pdo, $site_id); ?>
  </ul>
</div>

<!-- Link Modal -->
<style>
  .modal-backdrop{position:fixed;inset:0;background:rgba(0,0,0,.4);display:none;align-items:center;justify-content:center;z-index:1000}
  .modal{background:#fff;border:1px solid #e5e7eb;border-radius:8px;max-width:520px;width:92%;box-shadow:0 10px 30px rgba(0,0,0,.15)}
  .modal-header{padding:12px 16px;border-bottom:1px solid #e5e7eb;font-weight:600}
  .modal-body{padding:16px}
  .modal-footer{padding:12px 16px;border-top:1px solid #e5e7eb;display:flex;gap:8px;justify-content:flex-end}
  .field{margin-bottom:12px}
  .field label{display:block;font-size:12px;color:#475569;margin-bottom:6px}
  .field input[type=text]{width:100%;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px;font-size:14px}
  .choice{display:flex;gap:10px;margin-bottom:10px}
  .choice label{display:flex;gap:6px;align-items:center;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px;cursor:pointer}
  .hint{font-size:12px;color:#64748b}
  .btn-primary{background:#4f46e5;color:#fff;border:1px solid #4338ca}
  .btn{background:#f3f4f6;border:1px solid #e5e7eb;border-radius:6px;padding:8px 12px}
</style>

<div id="linkModal" class="modal-backdrop" aria-hidden="true">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="linkModalTitle">
    <div class="modal-header" id="linkModalTitle">메뉴 연결 설정</div>
    <div class="modal-body">
      <input type="hidden" id="link_menu_id" value="">
      <input type="hidden" id="link_menu_code" value="">
      <div class="choice">
        <label><input type="radio" name="link_type" value="external"> 외부 페이지 연결</label>
        <label><input type="radio" name="link_type" value="uri"> 페이지 이동(URI 직접입력)</label>
        <label><input type="radio" name="link_type" value="content"> 컨텐츠 등록(페이지 빌더)</label>
        <label><input type="radio" name="link_type" value="board"> 게시판 연결</label>
      </div>
      <div id="externalFields" class="field" style="display:none">
        <label>외부 URL</label>
        <input type="text" id="external_url" placeholder="https://example.com/path">
        <div class="field"><label><input type="checkbox" id="external_target_blank"> 새창 열기</label></div>
      </div>
      <div id="uriFields" class="field" style="display:none">
        <label>내부 URI</label>
        <input type="text" id="internal_uri" placeholder="/front/intro/about.php 또는 /custom/path">
        <div class="hint">사이트 내부 경로를 입력하세요.</div>
      </div>
      <div id="contentFields" class="field" style="display:none">
        <div class="hint">페이지 빌더를 열어 컨텐츠를 등록/수정합니다. 저장 시 DB에 반영됩니다. 기존 내용이 있으면 자동으로 불러옵니다.</div>
        <div class="field"><button type="button" class="btn" id="openBuilderBtn">페이지 빌더 열기</button></div>
      </div>
      <div id="boardFields" class="field" style="display:none">
        <label>게시판 선택</label>
        <select id="board_table" style="width:100%;border:1px solid #e5e7eb;border-radius:6px;padding:8px 10px">
          <option value="">게시판을 선택하세요</option>
        </select>
        <div class="hint">관리자 > 게시판 설정에서 등록한 게시판과 연결됩니다.</div>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn" onclick="adminMenu.closeLinkDialog()">취소</button>
      <button type="button" class="btn btn-primary" onclick="adminMenu.saveLink()">저장</button>
    </div>
  </div>

<!-- Add Child Menu Modal -->
<div id="addChildModal" class="modal-backdrop" aria-hidden="true">
  <div class="modal" role="dialog" aria-modal="true" aria-labelledby="addChildTitle">
    <div class="modal-header" id="addChildTitle">하위 메뉴 추가</div>
    <div class="modal-body">
      <input type="hidden" id="add_parent_code" value="">
      <input type="hidden" id="add_level" value="">
      <div class="field">
        <label>메뉴 이름 <span style="color:#ef4444">*</span></label>
        <input type="text" id="add_menu_name" placeholder="예: 시설 안내">
      </div>
      <div class="field">
        <label>슬러그 (영문/숫자/하이픈)</label>
        <input type="text" id="add_menu_slug" placeholder="예: facilities">
        <div class="hint">메뉴 전용 식별자(선택). 자동 라우팅/스타일에 활용될 수 있습니다.</div>
      </div>
      <div class="field">
        <label>링크 주소 (내부 경로 또는 외부 URL)</label>
        <input type="text" id="add_menu_url" placeholder="예: /front/intro/facilities/ 또는 /front/intro/facilities.php 또는 https://example.com">
        <div class="hint">내부 경로는 '/'로 시작해 주세요. '/'로 끝나면 폴더로 간주하여 index.php를 생성합니다.</div>
      </div>
      <div class="field">
        <label><input type="checkbox" id="add_menu_target_blank"> 새창 열기</label>
      </div>
      <div class="field">
        <label><input type="checkbox" id="add_menu_auto_fs" checked> 내부 경로일 경우 폴더/파일 자동 생성</label>
        <div class="hint">관리자 템플릿 index.php를 복사합니다. 대상 경로에 파일이 있으면 생성하지 않습니다.</div>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn" onclick="adminMenu.closeAddChild()">취소</button>
      <button type="button" class="btn btn-primary" onclick="adminMenu.submitAddChild()">추가</button>
    </div>
  </div>
  </div>
  </div>

  <!-- Settings Modal -->
  <div id="settingsModal" class="modal-backdrop" aria-hidden="true">
    <div class="modal" role="dialog" aria-modal="true" aria-labelledby="settingsTitle">
      <div class="modal-header" id="settingsTitle">메뉴 설정</div>
      <div class="modal-body">
        <input type="hidden" id="st_menu_id" value="">
        <div class="field">
          <label>메뉴명 <span style="color:#ef4444">*</span></label>
          <input type="text" id="st_menu_name" placeholder="예: 식물원 소개">
        </div>
        <div class="field">
          <label>슬러그 (영문/숫자/하이픈)</label>
          <input type="text" id="st_menu_slug" placeholder="예: about">
        </div>
        <div class="field">
          <label>링크(URL, 비워두면 페이지)</label>
          <input type="text" id="st_menu_url" placeholder="예: /front/intro/about/ 또는 https://example.com">
          <div class="hint">내부 경로는 '/'로 시작. 비우면 페이지 빌더 컨텐츠로 간주됩니다.</div>
        </div>
        <div class="field" style="display:flex;gap:12px;align-items:center">
          <label><input type="checkbox" id="st_menu_target"> 새창 열기</label>
          <label><input type="checkbox" id="st_menu_visible"> 메뉴 표시</label>
        </div>
        <div class="field">
          <label>노출 영역</label>
          <div class="choice">
            <label><input type="checkbox" id="st_pos_gnb" value="gnb"> GNB</label>
            <label><input type="checkbox" id="st_pos_footer" value="footer"> FOOTER</label>
            <label><input type="checkbox" id="st_pos_lnb" value="lnb"> LNB</label>
          </div>
          <div class="hint">선택한 영역 배지는 트리 목록에 표시됩니다.</div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn" onclick="adminMenu.closeSettings()">취소</button>
        <button type="button" class="btn btn-primary" onclick="adminMenu.submitSettings()">저장</button>
      </div>
    </div>
  </div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://code.jquery.com/ui/1.13.2/jquery-ui.min.js"></script>
<script>
$(function(){
  $('#admin-menu-tree, #admin-menu-tree ul').sortable({
    placeholder: 'placeholder',
    items: '> li',
    connectWith: '.menu-list, .submenu',
    axis: 'y'
  }).disableSelection();
});

const adminMenu = {
  addRoot(){
    const name = $('#new_menu_name').val().trim(); if(!name){ alert('메뉴 이름을 입력하세요'); return; }
    const fd = new FormData();
    fd.append('action','add_menu');
    fd.append('menu_name', name);
    fd.append('parent_code','');
    fd.append('level','1');
    fd.append('site_id','<?= (int)$site_id ?>');
    fetch('/admin/api/cms/cms_menu_api.php',{ method:'POST', body: fd }).then(r=>r.json()).then(res=>{
      if(res.success){ location.reload(); } else { alert(res.error||'추가 실패'); }
    }).catch(()=>alert('서버 오류'));
  },
  linkDialog(menuId, menuCode){
    $('#link_menu_id').val(String(menuId));
    $('#link_menu_code').val(String(menuCode));
    // reset
    $('input[name=link_type]').prop('checked', false);
    $('#external_url').val(''); $('#external_target_blank').prop('checked', false);
    $('#internal_uri').val('');
    $('#externalFields,#uriFields,#contentFields').hide();
    // preload existing
    const fd = new FormData(); fd.append('action','get_menu_details'); fd.append('menu_id', menuId);
    fetch('/admin/api/cms/cms_menu_api.php',{method:'POST',body:fd}).then(r=>r.json()).then(res=>{
      if(res.success && res.menu){
        const m = res.menu;
        if (m.mn_type == 2 && m.mn_url) { // link: distinguish external vs uri
          const url = String(m.mn_url||'').trim();
          const isExternal = /^https?:\/\//i.test(url);
          if (isExternal) {
            $('input[name=link_type][value="external"]').prop('checked', true);
            $('#externalFields').show();
            $('#external_url').val(url);
            $('#external_target_blank').prop('checked', m.mn_target == 1);
          } else {
            $('input[name=link_type][value="uri"]').prop('checked', true);
            $('#uriFields').show();
            $('#internal_uri').val(url);
          }
        } else if (m.mn_type == 0 && m.mn_code) {
          $('input[name=link_type][value="content"]').prop('checked', true);
          $('#contentFields').show();
        } else if (m.mn_type == 1 && m.mn_board) {
          $('input[name=link_type][value="board"]').prop('checked', true);
          $('#boardFields').show();
          // 보드 목록 로드 후 선택 유지
          adminMenu._loadBoards(function(){ $('#board_table').val(m.mn_board); });
        }
      }
    }).catch(()=>{});
    // open
    $('#linkModal').css('display','flex');
    // bind builder open
    $('#openBuilderBtn').off('click').on('click', ()=>{
      const code = $('#link_menu_code').val();
      if (typeof window.builder_openEditor === 'function') {
        window.builder_openEditor(code, <?= (int)$site_id ?>);
      } else {
        alert('에디터 초기화 함수를 찾을 수 없습니다. 페이지를 새로고침 해주세요.');
      }
    });
    // bind type switch
    $('input[name=link_type]').off('change').on('change', function(){
      const v = this.value;
      $('#externalFields').toggle(v==='external');
      $('#uriFields').toggle(v==='uri');
      $('#contentFields').toggle(v==='content');
      $('#boardFields').toggle(v==='board');
      if (v==='board') { adminMenu._loadBoards(); }
    });
  },
  closeLinkDialog(){ $('#linkModal').hide(); },
  saveLink(){
    const menuId = $('#link_menu_id').val();
    const code = $('#link_menu_code').val();
    const type = $('input[name=link_type]:checked').val();
    if(!type){ alert('연결 방식을 선택하세요.'); return; }
    const fd = new FormData(); fd.append('action','link_menu'); fd.append('menu_id', menuId);
    if (type==='external'){
      const url = $('#external_url').val().trim(); if(!url){ alert('URL을 입력하세요'); return; }
      fd.append('menu_type','2');
      fd.append('url', url);
      fd.append('target', $('#external_target_blank').is(':checked') ? '1':'0');
    } else if (type==='uri'){
      const uri = $('#internal_uri').val().trim(); if(!uri){ alert('URI를 입력하세요'); return; }
      fd.append('menu_type','2');
      fd.append('url', uri);
      fd.append('target','0');
    } else if (type==='content'){
      fd.append('menu_type','0');
      fd.append('page_code', code);
      fd.append('target','0');
    } else if (type==='board'){
      const bt = ($('#board_table').val()||'').trim(); if(!bt){ alert('게시판을 선택하세요'); return; }
      fd.append('menu_type','1');
      fd.append('board_table', bt);
      fd.append('target','0');
    }
    fetch('/admin/api/cms/cms_menu_api.php',{method:'POST', body: fd}).then(r=>r.json()).then(res=>{
      if(res.success){
        adminMenu.closeLinkDialog();
        alert('연결이 저장되었습니다.');
      } else { alert(res.error||'저장 실패'); }
    }).catch(()=>alert('서버 오류'));
  },
  _loadBoards(done){
    // 게시판 목록 조회 후 select 채우기
    const $sel = $('#board_table');
    if ($sel.data('loaded') === true) { if (typeof done==='function') done(); return; }
    $sel.prop('disabled', true);
    fetch('/admin/api/boards/index.php?per_page=1000&is_active=1')
      .then(r=>r.json()).then(res=>{
        $sel.empty().append('<option value="">게시판을 선택하세요</option>');
        const list = res && res.data && res.data.data ? res.data.data : [];
        list.forEach(item=>{
          const tn = item.table_name || '';
          const nm = item.name || tn;
          if (tn) { $sel.append('<option value="'+ tn +'">'+ nm +' ('+ tn +')</option>'); }
        });
        $sel.prop('disabled', false).data('loaded', true);
        if (typeof done==='function') done();
      }).catch(()=>{ $sel.prop('disabled', false); });
  },
  deleteContent(menuCode){
    if(!menuCode) return;
    if(!confirm('이 메뉴의 저장된 컨텐츠를 삭제하시겠습니까?\n이전 버전은 백업 테이블에 보관됩니다.')) return;
    const fd=new FormData();
    fd.append('action','delete_page_content');
    fd.append('page_code', menuCode);
    fd.append('site_id','<?= (int)$site_id ?>');
    fetch('/admin/api/cms/cms_menu_api.php',{method:'POST', body: fd}).then(r=>r.json()).then(res=>{
      if(res.success){
        alert('컨텐츠가 삭제되었습니다.');
        location.reload();
      } else { alert(res.error||'삭제 실패'); }
    }).catch(()=>alert('서버 오류'));
  },
  addChildDialog(parentCode, level){
    $('#add_parent_code').val(String(parentCode));
    $('#add_level').val(String(level));
    $('#add_menu_name').val('');
    $('#add_menu_slug').val('');
    $('#add_menu_url').val('');
    $('#add_menu_target_blank').prop('checked', false);
    $('#add_menu_auto_fs').prop('checked', true);
    $('#addChildModal').css('display','flex');
  },
  closeAddChild(){ $('#addChildModal').hide(); },
  submitAddChild(){
    const name = ($('#add_menu_name').val()||'').trim(); if(!name){ alert('메뉴 이름을 입력하세요'); return; }
    const slug = ($('#add_menu_slug').val()||'').trim();
    const url  = ($('#add_menu_url').val()||'').trim();
    const target = $('#add_menu_target_blank').is(':checked') ? '1' : '0';
    const autoFs = $('#add_menu_auto_fs').is(':checked') ? '1' : '0';
    const parentCode = $('#add_parent_code').val();
    const level = $('#add_level').val();

    const fd = new FormData();
    fd.append('action','add_menu');
    fd.append('menu_name', name);
    fd.append('parent_code', parentCode);
    fd.append('level', level);
    fd.append('site_id','<?= (int)$site_id ?>');
    if (slug) fd.append('menu_slug', slug);
    if (url) fd.append('menu_url', url);
    fd.append('menu_target', target);
    fd.append('auto_fs', autoFs);

    fetch('/admin/api/cms/cms_menu_api.php',{ method:'POST', body: fd })
      .then(r=>r.json())
      .then(res=>{
        if(res && res.success){
          $('#addChildModal').hide();
          location.reload();
        } else {
          alert((res && res.error) ? res.error : '추가 실패');
        }
      })
      .catch(()=>alert('서버 오류'));
  },
  edit(menuId){
    adminMenu.openSettings(menuId);
  },
  openSettings(menuId){
    // 초기화
    $('#st_menu_id').val(String(menuId));
    $('#st_menu_name').val('');
    $('#st_menu_slug').val('');
    $('#st_menu_url').val('');
    $('#st_menu_target').prop('checked', false);
    $('#st_menu_visible').prop('checked', true);
    $('#st_pos_gnb,#st_pos_footer,#st_pos_lnb').prop('checked', false);
    // 로드
    const fd = new FormData(); fd.append('action','get_menu_details'); fd.append('menu_id', menuId);
    fetch('/admin/api/cms/cms_menu_api.php', { method:'POST', body: fd }).then(r=>r.json()).then(res=>{
      if(!res.success||!res.menu){ alert(res.error||'로드 실패'); return; }
      const m = res.menu;
      $('#st_menu_name').val(m.mn_name||'');
      $('#st_menu_slug').val((m.mn_slug||'').toString());
      $('#st_menu_url').val(m.mn_url||'');
      $('#st_menu_target').prop('checked', m.mn_target==1);
      $('#st_menu_visible').prop('checked', m.mn_visible==1);
      const pos = (m.mn_positions||'').toString().toLowerCase().split(',').map(s=>s.trim()).filter(Boolean);
      if (pos.includes('gnb')) $('#st_pos_gnb').prop('checked', true);
      if (pos.includes('footer')) $('#st_pos_footer').prop('checked', true);
      if (pos.includes('lnb')) $('#st_pos_lnb').prop('checked', true);
      $('#settingsModal').css('display','flex');
    }).catch(()=>alert('서버 오류'));
  },
  closeSettings(){ $('#settingsModal').hide(); },
  submitSettings(){
    const menuId = $('#st_menu_id').val();
    const name = ($('#st_menu_name').val()||'').trim(); if(!name){ alert('메뉴명을 입력하세요'); return; }
    const slug = ($('#st_menu_slug').val()||'').trim();
    const url  = ($('#st_menu_url').val()||'').trim();
    const target = $('#st_menu_target').is(':checked') ? '1':'0';
    const visible = $('#st_menu_visible').is(':checked') ? '1':'0';
    const positions = [
      $('#st_pos_gnb').is(':checked') ? 'gnb' : '',
      $('#st_pos_footer').is(':checked') ? 'footer' : '',
      $('#st_pos_lnb').is(':checked') ? 'lnb' : ''
    ].filter(Boolean).join(',');
    const fd2 = new FormData();
    fd2.append('action','update_menu');
    fd2.append('menu_id', menuId);
    fd2.append('menu_name', name);
    fd2.append('menu_subtitle', '');
    fd2.append('menu_url', url);
    fd2.append('menu_description', '');
    fd2.append('menu_target', target);
    fd2.append('menu_visible', visible);
    if (slug) fd2.append('menu_slug', slug);
    fd2.append('menu_positions', positions);
    fetch('/admin/api/cms/cms_menu_api.php', { method:'POST', body: fd2 }).then(r=>r.json()).then(ret=>{
      if(ret.success){ $('#settingsModal').hide(); location.reload(); } else { alert(ret.error||'수정 실패'); }
    }).catch(()=>alert('서버 오류'));
  },
  openEditor(menuCode){
    if (typeof window.builder_openEditor === 'function') {
      window.builder_openEditor(menuCode, <?= (int)$site_id ?>);
    } else {
      alert('에디터 초기화 함수를 찾을 수 없습니다. 페이지를 새로고침 해주세요.');
    }
  },
  remove(menuId){ if(!confirm('삭제하시겠습니까?')) return; const fd=new FormData(); fd.append('action','delete_menu'); fd.append('menu_id', menuId); fetch('/admin/api/cms/cms_menu_api.php',{ method:'POST', body: fd }).then(r=>r.json()).then(res=>{ if(res.success){ location.reload(); } else { alert(res.error||'삭제 실패'); } }).catch(()=>alert('서버 오류')); },
  saveOrder(){
    const orders = [];
    $('#admin-menu-tree > li').each(function(idx){
      orders.push({ menu_id: $(this).data('id'), rank: idx+1 });
      $(this).find('> ul > li').each(function(sidx){ orders.push({ menu_id: $(this).data('id'), rank: sidx+1 }); });
    });
    const fd = new FormData(); fd.append('action','update_menu_order'); fd.append('menu_orders', JSON.stringify(orders));
    fetch('/admin/api/cms/cms_menu_api.php', { method:'POST', body: fd }).then(r=>r.json()).then(res=>{ if(res.success){ alert('순서 저장 완료'); } else { alert(res.error||'실패'); } }).catch(()=>alert('서버 오류'));
  }
};
</script>
