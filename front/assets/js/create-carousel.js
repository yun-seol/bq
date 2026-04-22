/* Create section carousels */
(function(){
  function initCreateCarousels(){
    var nodes = document.querySelectorAll('.js-create-carousel');
    nodes.forEach(function(el){
      if (el.__inited) return; // prevent double init
      el.__inited = true;
      var speed = parseInt(el.getAttribute('data-speed'), 10);
      if (!isFinite(speed) || speed <= 0) speed = 600;
      new Swiper(el, {
        loop: true,
        slidesPerView: 1,
        effect: 'fade',
        fadeEffect: { crossFade: true },
        speed: speed, // 1번: 500ms, 2번: 800ms
        autoplay: { delay: 3000, disableOnInteraction: false },
        allowTouchMove: true,
        watchSlidesProgress: true,
        roundLengths: true
      });
    });
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCreateCarousels);
  } else {
    initCreateCarousels();
  }
})();
