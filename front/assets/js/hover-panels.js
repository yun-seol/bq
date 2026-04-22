(function(){
  'use strict';

  function setup(root){
    if (!root) return;
    var panels = Array.from(root.querySelectorAll('.panel'));
    if (!panels.length) return;

    function clearActive(){
      panels.forEach(function(p){ p.classList.remove('is-hover'); });
      root.classList.remove('hovering');
    }

    function activate(panel){
      if (!panel) return;
      root.classList.add('hovering');
      panels.forEach(function(p){ if (p !== panel) p.classList.remove('is-hover'); });
      panel.classList.add('is-hover');
    }

    // Mouse
    panels.forEach(function(panel){
      panel.addEventListener('mouseenter', function(){ activate(panel); });
      panel.addEventListener('mouseleave', function(){
        // Remove only if pointer left the whole root
        var related = /** @type {Element|null} */(event.relatedTarget);
        if (related && root.contains(related)) return; // still inside root
        clearActive();
      });
    });

    root.addEventListener('mouseleave', clearActive);

    // Keyboard focus accessibility
    panels.forEach(function(panel){
      panel.setAttribute('tabindex', '0');
      panel.addEventListener('focus', function(){ activate(panel); }, true);
      panel.addEventListener('blur', function(){
        // delay to allow focus to move within
        setTimeout(function(){
          if (!root.contains(document.activeElement)) clearActive();
        }, 0);
      }, true);
    });

    // Touch support: first tap activates, second tap follows link
    panels.forEach(function(panel){
      var touchedOnce = false;
      panel.addEventListener('touchstart', function(e){
        if (!panel.classList.contains('is-hover')){
          activate(panel);
          touchedOnce = true;
          e.preventDefault();
          // auto-clear after a short duration if no second tap
          setTimeout(function(){ touchedOnce = false; }, 1200);
        } else if (touchedOnce) {
          // allow default click/visit
          touchedOnce = false;
        }
      }, { passive: false });
    });
  }

  function init(){
    document.querySelectorAll('[data-expanding-panels]').forEach(function(el){ setup(el); });
  }

  if (document.readyState === 'loading'){
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
