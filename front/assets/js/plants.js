/* Plants carousel initializer */
(function(){
  function initPlants(){
    var el = document.querySelector('.js-plants');
    if (!el || el.__inited) return;
    el.__inited = true;
    new Swiper(el, {
      loop: true,
      speed: 600,
      autoplay: { delay: 3000, disableOnInteraction: false },
      slidesPerView: 1,
      spaceBetween: 16,
      pagination: { el: el.querySelector('.swiper-pagination'), clickable: true },
      breakpoints: {
        576: { slidesPerView: 2, spaceBetween: 16 },
        992: { slidesPerView: 3, spaceBetween: 20 },
        1200:{ slidesPerView: 4, spaceBetween: 24 }
      }
    });
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPlants);
  } else {
    initPlants();
  }
})();
