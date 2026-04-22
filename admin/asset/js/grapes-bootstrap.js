;(function(){
  // External bootstrap for environments where inline scripts are restricted (CSP)
  document.addEventListener('DOMContentLoaded', function(){
    try { console.log('[GrapesBootstrap] loaded'); } catch(e){}
    if (window.__GJS_READY__) return;
    var containerSel = '#grapesjs-editor';
    function initCore(opts){
      try { return window.grapesjs.init(opts); } catch(e){ try{ console.warn('[GrapesBootstrap] init error', e); }catch(_){}; return null; }
    }
    function start(){
      if (!window.grapesjs || typeof window.grapesjs.init !== 'function') {
        setTimeout(start, 300);
        return;
      }
      // Core-only init (preset 제거: 호환성 오류 회피)
      var ed = initCore({ container: containerSel, height: '700px', storageManager: { type: null } });
      if (ed) {
        window.grapesEditor = ed; window.__GJS_READY__ = true;
        try { if (!ed.getHtml() || ed.getHtml().trim()===''){ ed.setComponents('<section class="section"><div class="container"><h2>새 페이지</h2><p>여기에 내용을 추가하세요.</p></div></section>'); } } catch(e){}
        try { ed.render(); } catch(e){}
        try { ed.refresh && ed.refresh(); } catch(e){}
        try { console.log('[GrapesBootstrap] initialized'); } catch(e){}

        // 기본 Blocks 등록 (프리셋 미사용이므로 수동 추가)
        try {
          var bm = ed.BlockManager;
          bm.add('section', { label: 'Section', category: 'Layout', content: '<section class="section"><div class="container"><h2 class="c-heading">섹션 제목</h2><p>설명</p></div></section>' });
          bm.add('two-col', { label: '2 Columns', category: 'Layout', content: '<section class="section"><div class="container" style="display:grid;grid-template-columns:1fr 1fr;gap:24px"><div><h3>왼쪽</h3><p>내용</p></div><div><h3>오른쪽</h3><p>내용</p></div></div></section>' });
          bm.add('text', { label: 'Text', category: 'Basic', content: '<p>텍스트를 입력하세요.</p>' });
          bm.add('heading', { label: 'Heading', category: 'Basic', content: '<h2 class="c-heading">제목</h2>' });
          bm.add('button', { label: 'Button', category: 'Basic', content: '<a class="btn" href="#">버튼</a>' });
          bm.add('image', { label: 'Image', category: 'Media', content: '<img src="/front/assets/images/placeholder-800x450.png" alt="" style="max-width:100%" />' });
          bm.render({ appendTo: '#gjs-blocks' });
        } catch(e) { try{ console.warn('[GrapesBootstrap] block add error', e);}catch(_){} }

        // 패널들 렌더링
        try { ed.Assets.render({ appendTo: '#gjs-assets' }); } catch(e){}
        try { ed.LayerManager.render({ appendTo: '#gjs-layers' }); } catch(e){}
        try { ed.StyleManager.render({ appendTo: '#gjs-sm' }); } catch(e){}
      } else {
        setTimeout(start, 500);
      }
    }
    start();
  });
})();
