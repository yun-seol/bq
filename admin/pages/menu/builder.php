<?php
// Admin CMS Page Builder (GrapesJS only)
$builderMode = 'grapes';
$pageTitle = 'GrapesJS Studio';
$pageSubtitle = '';
// 메뉴 UI는 본 화면에서 사용하지 않음
$showMenuUI = false;
// 현재 URL의 코드/사이트 파라미터 유지
$codeParam = isset($_GET['code']) ? trim($_GET['code']) : '';
$siteParam = isset($_GET['site']) ? (string)(int)$_GET['site'] : '0';

include __DIR__ . '/../../includes/header.php';
?>

<style>
/* Only GrapesJS: hide admin chrome but keep default GrapesJS panels visible */
body.gjs-only .sidebar { display: none !important; }
body.gjs-only #mainContent { margin-left: 0 !important; }
body.gjs-only .bg-white.border-b { display: none !important; }
body.gjs-only #grapesjs-editor { height: 100vh !important; border: 0 !important; margin: 0 !important; }

/* Mobile scroll/touch performance mitigations */
#grapesjs-editor {
  touch-action: manipulation;
  overscroll-behavior: contain;
  -webkit-overflow-scrolling: touch;
}
/* Builder global font override */
html, body, .gjs-editor, .gjs-one-bg, .gjs-two-color, .gjs-three-color, #grapesjs-editor, #gjs-blocks-dock {
  font-family: "Pretendard", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, "Helvetica Neue", Arial, "Apple SD Gothic Neo", "Noto Sans KR", "Malgun Gothic", sans-serif !important;
}
/* Alias missing main-fonts to Pretendard to avoid 404 font requests */
@font-face {
  font-family: 'main-fonts';
  src: local('Pretendard Variable'), local('Pretendard');
  font-style: normal;
  font-weight: 100 900;
  font-display: swap;
}
/* Keep default panels visible */
body.gjs-only #grapesjs-editor { margin-left: 0 !important; }
</style>
<!-- Blocks panel icon enhancements (fallback if preset CSS is missing) -->
<style>
  /* generic block tile look */
  .gjs-block { border-radius: 6px; overflow: hidden; }
  .gjs-block__media { display:flex; align-items:center; justify-content:center; height:64px; background:#2f2f2f; color:#fff; }
  .gjs-block__media:before { font-family: FontAwesome; font-size: 28px; line-height:1; }
  /* Column blocks */
  .gjs-block[data-id="column1"] .gjs-block__media:before { content: "\f0db"; } /* th-large */
  .gjs-block[data-id="column2"] .gjs-block__media:before { content: "\f0db"; }
  .gjs-block[data-id="column3"] .gjs-block__media:before { content: "\f0db"; }
  .gjs-block[data-id="column3-7"] .gjs-block__media:before { content: "\f0db"; }
  /* Basics */
  .gjs-block[data-id="text"] .gjs-block__media:before { content: "\f031"; } /* bold -> as text icon */
  .gjs-block[data-id="image"] .gjs-block__media:before { content: "\f03e"; } /* image */
  .gjs-block[data-id="link"] .gjs-block__media:before { content: "\f0c1"; } /* link */
  .gjs-block[data-id="link-block"] .gjs-block__media:before { content: "\f08e"; } /* external-link */
  .gjs-block[data-id="video"] .gjs-block__media:before { content: "\f03d"; } /* film */
  .gjs-block[data-id="map"] .gjs-block__media:before { content: "\f279"; } /* map-signs */
  .gjs-block[data-id="quote"] .gjs-block__media:before { content: "\f10d"; } /* quote-left */
  .gjs-block[data-id="text-section"] .gjs-block__media:before { content: "\f0f6"; } /* file-text-o */
  /* Extra */
  .gjs-block[data-id="navbar"] .gjs-block__media:before { content: "\f0c9"; } /* bars */
  .gjs-block[data-id="countdown"] .gjs-block__media:before { content: "\f017"; } /* clock-o */
  /* Titles */
  .gjs-block__title { font-family: "Pretendard", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, "Helvetica Neue", Arial, "Apple SD Gothic Neo", "Noto Sans KR", "Malgun Gothic", sans-serif; }
  .gjs-block-category .gjs-title { font-family: inherit; }
  /* Ensure right panel width leaves canvas visible */
  .gjs-pn-views-container { width: 280px; }
  .gjs-pn-views .gjs-pn-buttons .gjs-pn-btn { min-width: auto; }
  .gjs-blocks-c { padding: 8px; }
  .gjs-block { background:#1f1f1f; }
  .gjs-block .gjs-block__title { color:#eaeaea; }
  .gjs-category-title, .gjs-block-category .gjs-title { color:#ddd; }
  /* Make sure text icons fallback letters are hidden when FA icon exists */
  .gjs-block__media svg { display:none; }
  .gjs-block__media span { display:none; }
  /* Scroll improvements */
  .gjs-blocks-c { overscroll-behavior: contain; }
  
</style>

<!-- Fonts: Pretendard (로컬) -->
<link rel="stylesheet" href="/admin/asset/css/pretendard.css" />
<!-- Font Awesome (로컬) -->
<link rel="stylesheet" href="/admin/asset/fontawesome/css/font-awesome.min.css" />
<!-- GrapesJS (로컬 고정 경로) -->
<link rel="stylesheet" href="/admin/asset/grapesjs/grapes.min.css" />
<script src="/admin/asset/grapesjs/grapes.min.js"></script>
<!-- 플러그인(로컬 고정 경로) - 선 로드: 안정 구동 우선 -->
<script src="/admin/asset/grapesjs-plugins/grapesjs-blocks-basic.min.js"></script>
<script src="/admin/asset/grapesjs-plugins/grapesjs-preset-webpage.min.js"></script>
<script src="/admin/asset/grapesjs-plugins/grapesjs-plugin-forms.min.js"></script>
<script src="/admin/asset/grapesjs-plugins/grapesjs-component-countdown.min.js"></script>
<script src="/admin/asset/grapesjs-plugins/grapesjs-navbar.min.js"></script>
<script src="/admin/asset/grapesjs-plugins/grapesjs-tabs.min.js"></script>
<script src="/admin/asset/grapesjs-plugins/grapesjs-custom-code.min.js"></script>
<script src="/admin/asset/grapesjs-plugins/grapesjs-plugin-export.min.js"></script>
<!-- Demo preset CSS: 항상 로드 -->
<link rel="stylesheet" href="/admin/asset/grapesjs-plugins/grapesjs-preset-webpage.min.css" />
<!-- Post-CSS overrides (must be AFTER grapes.min.css) -->
<style>
  /* Remap 'main-fonts' (used by some themes) to Pretendard to stop network font requests */
  @font-face {
    font-family: 'main-fonts';
    src: local('Pretendard Variable'), local('Pretendard'),
         url('/admin/asset/fonts/pretendard/woff2/Pretendard-Regular.woff2') format('woff2'),
         url('/admin/asset/fonts/pretendard/woff/Pretendard-Regular.woff') format('woff');
    font-style: normal;
    font-weight: 100 900;
    font-display: swap;
  }
  /* Force builder UI to use Pretendard even if grapes.css sets another family later */
  html, body, .gjs-editor, .gjs-one-bg, .gjs-two-color, .gjs-three-color, #grapesjs-editor, #gjs-blocks-dock, .gjs-pn-panel, .gjs-cv-canvas {
    font-family: "Pretendard", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, "Helvetica Neue", Arial, "Apple SD Gothic Neo", "Noto Sans KR", "Malgun Gothic", sans-serif !important;
  }
</style>
<!-- 주의: 이 페이지에서는 중복 초기화를 방지하기 위해 grapes-bootstrap.js를 로드하지 않습니다. -->


<div class="w-full">
    <div id="grapesjs-editor" style="border:0;height:100vh;background:#fff;position:relative;"></div>
    
</div>
<!-- Use default GrapesJS panels (no custom containers) -->
<script>
// 플러그인은 정적 <script>로 선로딩 되었음
(function(){
    document.addEventListener('DOMContentLoaded', function(){
        // 브라우저 확장(content.js)에서 발생하는 "Untrusted event" 콘솔 에러를 필터링
        try {
          const IGNORE_ERR_MSG = 'Untrusted event';
          window.addEventListener('error', function(e){
            const msg = String(e?.message || '');
            const src = String(e?.filename || '');
            if (msg.includes(IGNORE_ERR_MSG) || src.includes('content.js')) {
              // 콘솔 표시 억제
              e?.stopImmediatePropagation?.();
              return true; // prevent default logging
            }
          }, true);
          window.addEventListener('unhandledrejection', function(e){
            const msg = String(e?.reason && e.reason.message ? e.reason.message : e?.reason || '');
            if (msg.includes('Untrusted event')) {
              e?.preventDefault?.();
              e?.stopImmediatePropagation?.();
              return true;
            }
          }, true);
          // 선택: 해당 에러만 숨기도록 console.error 래핑
          const _cerr = console.error?.bind(console);
          console.error = function(){
            try {
              const s = Array.from(arguments).map(a=>String(a)).join(' ');
              if (s.includes('Untrusted event')) return; // drop
            } catch(_){}
            return _cerr && _cerr.apply(console, arguments);
          };
        } catch(_){}
        const BUILDER_MODE = 'grapes';
        let grapesEditor = null;
        function ensureGrapesReady(callback){
            if (window.grapesjs && typeof window.grapesjs.init === 'function') { console.log('[GrapesJS] already available'); callback(); return; }
            // 로컬 소스만 사용
            const sources = [
                { css: '/admin/asset/grapesjs/grapes.min.css', js: '/admin/asset/grapesjs/grapes.min.js' }
            ];
            let idx = 0;
            const tryNext = () => {
                if (window.grapesjs && typeof window.grapesjs.init === 'function') { callback(); return; }
                if (idx >= sources.length) { alert('GrapesJS 로드를 실패했습니다. 네트워크 또는 방화벽 설정을 확인해 주세요.'); return; }
                const src = sources[idx++];
                // Always append new CSS/JS for this attempt
                const l=document.createElement('link'); l.rel='stylesheet'; l.href=src.css; l.setAttribute('data-gjs-css', String(idx)); l.onerror=function(){ l.remove(); tryNext(); }; document.head.appendChild(l);
                const s=document.createElement('script'); s.src=src.js; s.async=true; s.setAttribute('data-gjs-js', String(idx));
                s.onload=function(){ if (window.grapesjs && typeof window.grapesjs.init==='function'){ callback(); } else { tryNext(); } };
                s.onerror=function(){ s.remove(); tryNext(); };
                document.head.appendChild(s);
            };
            tryNext();
        }
        {
            // GrapesJS 초기화 (동적 로드 보장)
            console.log('[GrapesJS] ensure ready ...');
            ensureGrapesReady(async function(){
                console.log('[GrapesJS] init now');
                // 플러그인은 정적으로 미리 로드되어 있음
                // SDK Getting Started style init
                try {
                    grapesEditor = grapesjs.init({
                        container: '#grapesjs-editor',
                        height: '100vh',
                        width: '100%',
                        fromElement: false,
                        storageManager: false,
                        canvas: {
                          styles: [
                            '/admin/asset/css/pretendard.css',
                            '/admin/asset/grapesjs-plugins/grapesjs-preset-webpage.min.css'
                          ]
                        },
                        // Use default panels/managers provided by GrapesJS and preset-webpage
                        // 호환성이 검증된(이 프로젝트에서 설치된) 기본 플러그인 ID만 적용
                        // 필요 시 아래 목록을 점진적으로 늘리세요.
                        plugins: [
                          'gjs-preset-webpage',
                          'gjs-plugin-forms',
                          'gjs-blocks-basic',
                          'gjs-component-countdown',
                          'grapesjs-navbar',
                          'grapesjs-tabs',
                          'grapesjs-custom-code',
                          'gjs-plugin-export',
                        ],
                        pluginsOpts: {}
                    });

                    // 패널 버튼 추가: 저장(다운로드 아이콘), 사이드바 토글(디바이스 옆)
                    try {
                      const pn = grapesEditor.Panels;
                      // 저장 버튼 (options 그룹 왼쪽 상단)
                      pn.addButton('options', [{
                        id: 'save-db',
                        className: 'fa fa-download',
                        command: 'cms:save-db',
                        attributes: { title: 'Save to DB' }
                      }]);

                      // 사이드바 토글 버튼 (devices-c 그룹 - 데스크탑 옆)
                      pn.addButton('devices-c', [{
                        id: 'toggle-sidebar',
                        className: 'fa fa-outdent',
                        command: 'cms:toggle-sidebar',
                        attributes: { title: 'Toggle Blocks Sidebar' }
                      }]);
                    } catch(e) { console.warn('Panel buttons add failed', e); }

                    // 저장 커맨드 구현
                    grapesEditor.Commands.add('cms:save-db', {
                      async run(ed, sender){
                        try {
                          sender && sender.set('active', true);
                          const html = ed.getHtml();
                          const css = ed.getCss();
                          const json = JSON.stringify(ed.getComponents());
                          const page_code = <?php echo json_encode($codeParam); ?>;
                          const page_site = <?php echo (int)$siteParam; ?>;
                          const body = new URLSearchParams();
                          body.set('content', json);
                          body.set('html', `<style>${css}</style>${html}`);
                          body.set('page_code', page_code || '');
                          body.set('page_site', String(page_site));
                          const resp = await fetch('/admin/api/cms/save_content.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body.toString() });
                          const data = await resp.json();
                          if (!data.success) throw new Error(data.error || 'Save failed');
                          __toast('저장 완료');
                        } catch(err){
                          console.error('Save error', err);
                          __toast('저장 실패: ' + (err && err.message ? err.message : err));
                        } finally { sender && sender.set('active', false); }
                      }
                    });

                    // 사이드바 토글 구현: Blocks 패널 열고/닫기 토글
                    grapesEditor.Commands.add('cms:toggle-sidebar', {
                      run(ed, sender){
                        try {
                          const pn = ed.Panels;
                          const btn = pn?.getButton('views', 'open-blocks');
                          if (btn) btn.set('active', !btn.get('active'));
                          if (btn && btn.get('active')) {
                            ed.runCommand('open-blocks');
                          } else {
                            // 최신 버전에서는 토글만 수행 (close 명령은 미제공일 수 있음)
                          }
                        } catch(e){ console.warn('toggle sidebar failed', e); }
                      }
                    });

                    // 간단 토스트
                    function __toast(msg){
                      let el = document.getElementById('cms-toast');
                      if (!el){
                        el = document.createElement('div');
                        el.id = 'cms-toast';
                        el.style.cssText = 'position:fixed;right:16px;bottom:16px;background:#323232;color:#fff;padding:10px 14px;border-radius:6px;z-index:9999;opacity:0;transition:opacity .2s';
                        document.body.appendChild(el);
                      }
                      el.textContent = String(msg || '');
                      el.style.opacity = '1';
                      setTimeout(()=>{ el.style.opacity = '0'; }, 1500);
                    }

                    // 에디터 로드 완료 후 Blocks 패널을 열어 컨테이너 생성 순서 문제 방지
                    grapesEditor.on('load', () => {
                      try {
                        const pn = grapesEditor.Panels;
                        const openBlocksBtn = pn?.getButton('views', 'open-blocks');
                        if (openBlocksBtn) openBlocksBtn.set('active', true);
                        grapesEditor.runCommand('open-blocks');
                        const bmAll = grapesEditor.BlockManager.getAll();
                        console.log('[GrapesJS] Blocks loaded:', bmAll?.length, bmAll?.map?.(b=>b.get('id')));
                        // Fallback: if no blocks registered by plugins, add a minimal set
                        const bm = grapesEditor.BlockManager;
                        if (!bm.getAll() || bm.getAll().length === 0) {
                          console.warn('[GrapesJS] No blocks found from plugins. Adding fallback basic blocks.');
                          bm.add('section', { label: 'Section', category: 'Basic', content: '<section class="section"><div class="container"><h1>Section</h1></div></section>' });
                          bm.add('text', { label: 'Text', category: 'Basic', content: { type: 'text', content: 'Insert your text here' } });
                          bm.add('image', { label: 'Image', category: 'Basic', content: { type: 'image', src: 'https://via.placeholder.com/350x150' } });
                          bm.add('button', { label: 'Button', category: 'Basic', content: '<a class="btn" href="#">Button</a>' });
                        }
                      } catch(e) { console.warn('Failed to open Blocks panel after load', e); }
                    });

                    // 캔버스 기본 폰트를 Pretendard로 강제 (비어있지 않은 경우에도 적용)
                    try {
                      grapesEditor.addStyle('body { font-family: "Pretendard", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, "Helvetica Neue", Arial, "Apple SD Gothic Neo", "Noto Sans KR", "Malgun Gothic", sans-serif; }');
                    } catch(e) { console.warn('Failed to inject base canvas font style', e); }
                } catch(errCore) {
                    console.error('[GrapesJS] core init failed', errCore);
                    alert('GrapesJS 초기화 실패: ' + (errCore && errCore.message ? errCore.message : errCore));
                    return;
                }

                // 전역 노출 및 상태 플래그
                window.grapesEditor = grapesEditor;
                window.__GJS_READY__ = true;
                console.log('[GrapesJS] initialized', grapesEditor?.getConfig?.());

                // 추가 플러그인(탭/커스텀코드/익스포트)은 안정 확인 후 순차적으로 활성화 권장

                // Inject LOCAL demo template (offline)
                async function injectOfficialDemo() {
                  try {
                    const isEmpty = !grapesEditor.getHtml() || grapesEditor.getHtml().trim() === '';
                    if (!isEmpty) return;
                    const resp = await fetch('/admin/asset/grapesjs/templates/demo.html', { cache: 'no-store' });
                    if (!resp.ok) throw new Error('Failed to load demo template');
                    const html = await resp.text();
                    grapesEditor.setComponents(html);
                    // Keep Pretendard as base font inside canvas
                    grapesEditor.addStyle('body { font-family: "Pretendard", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen, Ubuntu, Cantarell, "Helvetica Neue", Arial, "Apple SD Gothic Neo", "Noto Sans KR", "Malgun Gothic", sans-serif; }');
                  } catch(e) { console.warn('Official demo template load failed', e); }
                }
                injectOfficialDemo();

                // Using default GrapesJS panels (like demo). No custom blocks dock needed.

                // No custom blocks: use GrapesJS defaults / preset-webpage when available
                grapesReady = true;
                // Switch to Grapes-only view and show Blocks dock
                try { setupGrapesOnly(); } catch(e) { console.warn(e); }
            });
            // 안전장치: 일정 시간 내 준비가 안 되면 재시도
            let guardTries = 0;
            const guard = setInterval(function(){
                guardTries++;
                if (window.__GJS_READY__) { clearInterval(guard); return; }
                console.log('[GrapesJS] guard retry', guardTries);
                if (guardTries >= 5) { clearInterval(guard); return; }
                try {
                    if (typeof window.grapesjs?.init === 'function' && !window.grapesEditor) {
                        grapesEditor = grapesjs.init({ container: '#grapesjs-editor', height: '100vh', width:'100%', storageManager: false });
                        window.grapesEditor = grapesEditor; window.__GJS_READY__ = true; grapesReady = true;
                    }
                } catch(e) { console.warn('[GrapesJS] retry init failed', e); }
            }, 500);
        }

        // 최종 안전장치: window.onload 시점 폴백
        window.addEventListener('load', function(){
            if (window.__GJS_READY__) return;
            try { if (typeof window.grapesjs?.init === 'function') {
                const ed = grapesjs.init({ container: '#grapesjs-editor', height: '100vh', width: '100%', storageManager: false });
                window.grapesEditor = ed; window.__GJS_READY__ = true; }
            } catch(e){}
        });

        // Only-Grapes setup: hide admin chrome and expand editor
        function setupGrapesOnly(){
            document.body.classList.add('gjs-only');
        }
    });
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
