(function(){
  // 서브페이지에서는 헤더 고정(Sticky) 기능 비활성화
  try {
    if (document.body && document.body.classList.contains('is-subpage')) {
      return;
    }
  } catch(e) {}
  function getScrollY(){
    return window.scrollY || window.pageYOffset || document.documentElement.scrollTop || document.body.scrollTop || 0;
  }

  function applyHeaderOffset(){
    const header = document.querySelector('.header');
    const scrolled = getScrollY() > 0;
    if (scrolled) {
      document.body.classList.add('has-fixed-header');
      if (header) header.classList.add('fixed');
    } else {
      document.body.classList.remove('has-fixed-header');
      if (header) header.classList.remove('fixed');
    }
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function(){
      applyHeaderOffset();
      const wrap = document.querySelector('.wrap');
      window.addEventListener('scroll', applyHeaderOffset, { passive: true });
      document.addEventListener('scroll', applyHeaderOffset, { passive: true });
      if (wrap) wrap.addEventListener('scroll', applyHeaderOffset, { passive: true });
      window.addEventListener('wheel', applyHeaderOffset, { passive: true });
      window.addEventListener('touchmove', applyHeaderOffset, { passive: true });
      window.addEventListener('resize', applyHeaderOffset);
    });
  } else {
    applyHeaderOffset();
    const wrap = document.querySelector('.wrap');
    window.addEventListener('scroll', applyHeaderOffset, { passive: true });
    document.addEventListener('scroll', applyHeaderOffset, { passive: true });
    if (wrap) wrap.addEventListener('scroll', applyHeaderOffset, { passive: true });
    window.addEventListener('wheel', applyHeaderOffset, { passive: true });
    window.addEventListener('touchmove', applyHeaderOffset, { passive: true });
    window.addEventListener('resize', applyHeaderOffset);
  }
})();
