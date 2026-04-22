(function(){
  function onReady(fn){ if (document.readyState !== 'loading') fn(); else document.addEventListener('DOMContentLoaded', fn); }
  onReady(function(){
    try{ console.log('[GrapesActions] ready'); }catch(e){}
    // Wait until Grapes editor is ready
    function runWhenReady(cb){ if (window.__GJS_READY__ && window.grapesEditor) cb(); else setTimeout(function(){ runWhenReady(cb); }, 150); }

    // Templates
    var TEMPLATES = {
      hero: [
        '<section class="section" style="padding:72px 0;background:#f3f4f6">',
        '  <div class="container" style="text-align:center">',
        '    <h1 class="c-heading" style="font-size:2.25rem">식물원에 오신 것을 환영합니다</h1>',
        '    <p style="margin:12px 0 20px;color:#4b5563">자연과 교감하는 특별한 시간을 만들어 보세요.</p>',
        '    <a class="btn" href="#">둘러보기</a>',
        '  </div>',
        '</section>'
      ].join('\n'),
      'two-col': [
        '<section class="section">',
        '  <div class="container" style="display:grid;grid-template-columns:1fr 1fr;gap:24px">',
        '    <div><h2 class="c-heading--sub">소개</h2><p>좌측 내용</p></div>',
        '    <div><h2 class="c-heading--sub">정보</h2><p>우측 내용</p></div>',
        '  </div>',
        '</section>'
      ].join('\n'),
      cards3: [
        '<section class="section">',
        '  <div class="container" style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px">',
        '    <div style="border:1px solid #e5e7eb;border-radius:8px;padding:16px"><h3 class="c-heading--sub">카드 1</h3><p>내용</p><a class="btn" href="#">자세히</a></div>',
        '    <div style="border:1px solid #e5e7eb;border-radius:8px;padding:16px"><h3 class="c-heading--sub">카드 2</h3><p>내용</p><a class="btn" href="#">자세히</a></div>',
        '    <div style="border:1px solid #e5e7eb;border-radius:8px;padding:16px"><h3 class="c-heading--sub">카드 3</h3><p>내용</p><a class="btn" href="#">자세히</a></div>',
        '  </div>',
        '</section>'
      ].join('\n'),
      faq: [
        '<section class="section">',
        '  <div class="container">',
        '    <h2 class="c-heading">FAQ</h2>',
        '    <details style="margin:8px 0" open><summary><strong>입장 시간은 어떻게 되나요?</strong></summary><p style="margin-top:8px">오전 9시부터 오후 6시까지 운영합니다.</p></details>',
        '    <details style="margin:8px 0"><summary><strong>단체 예약이 가능한가요?</strong></summary><p style="margin-top:8px">가능합니다. 예약 페이지를 확인하세요.</p></details>',
        '  </div>',
        '</section>'
      ].join('\n'),
      tabs: [
        '<section class="section">',
        '  <div class="container">',
        '    <div class="c-tabs">',
        '      <ul class="c-tabs__nav"><li class="is-active">탭1</li><li>탭2</li></ul>',
        '      <div class="c-tabs__panes">',
        '        <div class="c-tabs__pane is-active"><p>탭1 내용입니다.</p></div>',
        '        <div class="c-tabs__pane"><p>탭2 내용입니다.</p></div>',
        '      </div>',
        '    </div>',
        '  </div>',
        '</section>'
      ].join('\n'),
      table: '<section class="section"><div class="container"><table class="c-table"><thead><tr><th>항목</th><th>값</th></tr></thead><tbody><tr><td>A</td><td>1</td></tr><tr><td>B</td><td>2</td></tr></tbody></table></div></section>',
      list: '<section class="section"><div class="container"><ul class="c-list"><li>항목 1</li><li>항목 2</li><li>항목 3</li></ul></div></section>'
    };

    function insertTemplate(key){
      if (!key || !TEMPLATES[key]) return;
      runWhenReady(function(){ try { 
        window.grapesEditor.addComponents(TEMPLATES[key]);
        try{ console.log('[GrapesActions] inserted template:', key); }catch(e){}
      } catch(e){ try{ console.warn('[GrapesActions] insert error', e);}catch(_){} } });
    }

    // Bind buttons (CSP-safe as external file)
    var btnDefault = document.getElementById('btnInsertTemplate');
    if (btnDefault) {
      btnDefault.addEventListener('click', function(ev){
        ev.preventDefault();
        runWhenReady(function(){
          try {
            var html = [
              '<section class="section">',
              '  <div class="container">',
              '    <h1 class="c-heading">페이지 제목</h1>',
              '    <p>여기는 소개 문단입니다. 페이지 개요를 간단히 작성하세요.</p>',
              '  </div>',
              '</section>'
            ].join('\n');
            window.grapesEditor.addComponents(html);
            try{ console.log('[GrapesActions] default template inserted'); }catch(e){}
          } catch(e){}
        });
      });
    }

    var tplSelect = document.getElementById('tplSelect');
    var btnInsertTpl = document.getElementById('btnInsertTplSelect');
    if (tplSelect && btnInsertTpl) {
      btnInsertTpl.addEventListener('click', function(ev){ ev.preventDefault(); insertTemplate(tplSelect.value); });
    }
  });
})();
