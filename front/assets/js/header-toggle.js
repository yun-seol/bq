(function(){
  var THRESHOLD = 500; // px
  var ticking = false;
  function onScroll(){
    if (ticking) return;
    ticking = true;
    requestAnimationFrame(function(){
      ticking = false;
      var y = window.scrollY || window.pageYOffset || 0;
      var body = document.body;
      var header = document.querySelector('.header');
      if (!header || !body) return;
      if (y >= THRESHOLD) {
        if (!header.classList.contains('fixed')) header.classList.add('fixed');
        if (!body.classList.contains('header-fixed-active')) body.classList.add('header-fixed-active');
      } else {
        header.classList.remove('fixed');
        body.classList.remove('header-fixed-active');
      }
    });
  }
  function init(){
    onScroll();
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll);
    document.addEventListener('DOMContentLoaded', onScroll);
    window.addEventListener('load', onScroll);
  }
  init();
})();
