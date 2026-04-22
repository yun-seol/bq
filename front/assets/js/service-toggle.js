/* Service section: toggle active state and preview image */
(function(){
  function qs(sel, root){ return (root||document).querySelector(sel); }
  function qsa(sel, root){ return Array.prototype.slice.call((root||document).querySelectorAll(sel)); }

  function setActiveToggle(toggle){
    var container = toggle && toggle.closest('.service-cnt');
    if (!container) return;
    // deactivate all
    qsa('.js-service-toggle', container).forEach(function(t){
      t.classList.remove('active');
      var item = t.closest('.service-item');
      if (item) item.classList.remove('active');
      var cnt = item && item.querySelector('.js-service-item__cnt');
      if (cnt) cnt.classList.remove('active');
    });
    // activate selected
    toggle.classList.add('active');
    var item2 = toggle.closest('.service-item');
    if (item2) item2.classList.add('active');
    var cnt2 = item2 && item2.querySelector('.js-service-item__cnt');
    if (cnt2) cnt2.classList.add('active');

    // update preview image
    var imgUrl = toggle.getAttribute('data-image');
    var preview = qs('.js-service-preview', container);
    var caption = qs('.js-service-caption', container);
    if (preview && imgUrl) {
      // fade update
      preview.style.opacity = '0';
      setTimeout(function(){
        preview.src = imgUrl;
        preview.onload = function(){ preview.style.opacity = '1'; };
      }, 150);
    }
    // update caption to the current title
    if (caption) {
      var titleEl = toggle.querySelector('.service-item__title');
      var text = titleEl ? (titleEl.textContent||'').trim() : '';
      if (text) caption.textContent = text;
    }
  }

  function initServiceToggles(){
    var toggles = qsa('.js-service-toggle');
    if (!toggles.length) return;
    // bind clicks
    toggles.forEach(function(t){
      t.addEventListener('click', function(e){
        e.preventDefault();
        setActiveToggle(t);
        // update hash to reflect selection (optional)
        var title = t.querySelector('.service-item__title');
        if (title) {
          var key = (title.textContent || '').trim();
          if (key) {
            try { history.replaceState(null, '', '#'+encodeURIComponent(key)); } catch(_){}
          }
        }
      });
    });

    // pick initial: hash or the one already active
    var initial = (function(){
      var hash = decodeURIComponent((location.hash||'').replace(/^#/, ''));
      if (hash) {
        for (var i=0;i<toggles.length;i++){
          var t = toggles[i];
          var title = t.querySelector('.service-item__title');
          if (title && title.textContent.trim() === hash) return t;
        }
      }
      for (var j=0;j<toggles.length;j++) if (toggles[j].classList.contains('active')) return toggles[j];
      return toggles[0];
    })();
    if (initial) setActiveToggle(initial);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initServiceToggles);
  } else {
    initServiceToggles();
  }
})();
