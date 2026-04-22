/* Hero Video Carousel with Blur Intro */
(function() {
  const SLIDE_DURATION = 5000; // 5s per slide
  const BLUR_READY_DELAY = 50; // minimal delay to allow CSS transition to kick in

  function initHeroVideoCarousel() {
    const sliderEl = document.querySelector('.hero-video-slider .swiper-container, .hero-video-slider .swiper');
    if (!sliderEl) {
      // hero-video-slider가 없으면 조용히 종료 (simple-hero만 사용 중)
      return;
    }
    if (typeof Swiper === 'undefined') {
      console.warn('[hero] Swiper library not loaded');
      fallbackPlayFirstVideo();
      return;
    }

    try {
      const swiper = new Swiper(sliderEl, {
        loop: true,
        autoplay: { delay: SLIDE_DURATION, disableOnInteraction: false },
        speed: 600,
        effect: 'fade',
        fadeEffect: { crossFade: true },
        pagination: { el: '.hero-video-slider .swiper-pagination', clickable: true },
        navigation: { nextEl: '.hero-video-slider .swiper-button-next', prevEl: '.hero-video-slider .swiper-button-prev' },
        on: {
          init: function() {
            handleSlideChange(this);
          },
          slideChangeTransitionStart: function() {
            handleSlideChange(this);
          }
        }
      });
    } catch (e) {
      console.warn('[hero] Swiper init failed', e);
      fallbackPlayFirstVideo();
    }
  }

  function handleSlideChange(swiper) {
    const slides = swiper.slides;
    slides.forEach((slide) => {
      const videoWrap = slide.querySelector('.hero-video');
      const video = slide.querySelector('video');
      if (!videoWrap || !video) return;

      if (slide.classList.contains('swiper-slide-active')) {
        // active slide: reset to start, play, remove blur after short delay
        const startAt = (video.dataset.start ? parseFloat(video.dataset.start) : 0) || 0;
        // Ensure attributes for mobile autoplay
        video.muted = true;
        video.playsInline = true;
        video.setAttribute('playsinline', '');
        video.setAttribute('muted', '');
        video.setAttribute('autoplay', '');

        const seekAndPlay = () => {
          try { video.currentTime = startAt; } catch(e) {}
          const p = video.play();
          if (p && typeof p.catch === 'function') {
            p.catch(() => {
              // retry once after a brief delay
              setTimeout(() => {
                video.play().catch(() => {
                  // Even if playback fails due to policy, ensure visual is shown
                  videoWrap.classList.add('is-ready');
                });
              }, 200);
            });
          }
        };

        if (video.readyState >= 1) {
          seekAndPlay();
        } else {
          const onMeta = () => { video.removeEventListener('loadedmetadata', onMeta); seekAndPlay(); };
          video.addEventListener('loadedmetadata', onMeta);
          // As a safety, try to load
          try { video.load(); } catch(e) {}
        }
        videoWrap.classList.remove('is-ready');
        setTimeout(() => videoWrap.classList.add('is-ready'), BLUR_READY_DELAY);
      } else {
        // pause others
        video.pause();
      }
    });
  }

  // Simple Hero (standalone) initializer
  function initSimpleHero() {
    const el = document.querySelector('.simple-hero-swiper');
    if (!el) return;
    if (typeof Swiper === 'undefined') {
      console.warn('[simple-hero] Swiper not loaded');
      return;
    }
    const sh = new Swiper(el, {
      loop: true,
      autoplay: { delay: 5000, disableOnInteraction: false },
      speed: 700,
      effect: 'fade',
      fadeEffect: { crossFade: true },
      pagination: { el: '.simple-hero__pagination', type: 'progressbar' },
      navigation: { nextEl: '.simple-hero__next', prevEl: '.simple-hero__prev' },
      on: {
        init() { handleSimpleHero(this); },
        slideChangeTransitionStart() { handleSimpleHero(this); }
      }
    });
  }

  function handleSimpleHero(swiper) {
    // Determine real slides count (exclude duplicates created by loop)
    const realSlides = Array.from(swiper.slides).filter(s => !s.classList.contains('swiper-slide-duplicate'));
    const total = realSlides.length || swiper.slides.length;
    const current = (typeof swiper.realIndex === 'number' ? swiper.realIndex : swiper.activeIndex) + 1;
    const delay = (swiper.params.autoplay && swiper.params.autoplay.delay) ? swiper.params.autoplay.delay : 5000;

    swiper.slides.forEach((slide) => {
      const v = slide.querySelector('video');
      const progressWrap = slide.querySelector('.simple-hero__progress');
      const currentEl = progressWrap ? progressWrap.querySelector('.progress-current') : null;
      const totalEl = progressWrap ? progressWrap.querySelector('.progress-total') : null;
      const fill = progressWrap ? progressWrap.querySelector('.progress-bar__fill') : null;
      const titleEl = slide.querySelector('.simple-hero__title');
      const subEl = slide.querySelector('.simple-hero__subtitle');
      const ctaEl = slide.querySelector('.simple-hero__cta');

      if (totalEl) totalEl.textContent = String(total);

      if (slide.classList.contains('swiper-slide-active')) {
        // Update current counter
        if (currentEl) currentEl.textContent = String(current);

        // Animate progress bar fill
        if (fill) {
          fill.style.transition = 'none';
          fill.style.width = '0%';
          // Force reflow
          // eslint-disable-next-line no-unused-expressions
          fill.offsetHeight;
          fill.style.transition = `width ${delay}ms linear`;
          requestAnimationFrame(() => { fill.style.width = '100%'; });
        }

        // Play active video
        if (v) {
          v.muted = true; v.playsInline = true; v.setAttribute('playsinline',''); v.setAttribute('muted',''); v.setAttribute('autoplay','');
          try { v.currentTime = 0; } catch(e) {}
          const p = v.play(); if (p && p.catch) p.catch(() => {});
        }

        // Text reveal animation
        if (titleEl) {
          titleEl.classList.add('text-fade-up');
          // force reflow to restart animation if needed
          void titleEl.offsetWidth;
          titleEl.classList.add('is-in');
        }
        if (subEl) {
          subEl.classList.add('text-fade-up');
          subEl.classList.add('text-delay-1');
          void subEl.offsetWidth;
          subEl.classList.add('is-in');
        }
        if (ctaEl) {
          ctaEl.classList.add('text-fade-up');
          ctaEl.classList.add('text-delay-2');
          void ctaEl.offsetWidth;
          ctaEl.classList.add('is-in');
        }
      } else {
        // Reset other slides
        if (fill) {
          fill.style.transition = 'none';
          fill.style.width = '0%';
        }
        if (v) v.pause();

        // remove reveal state from inactive slides
        [titleEl, subEl, ctaEl].forEach((el) => { if (el) el.classList.remove('is-in'); });
      }
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => { initHeroVideoCarousel(); initSimpleHero(); });
  } else {
    // DOM already ready
    initHeroVideoCarousel();
    initSimpleHero();
  }

  // Fallback: play the first hero video as background if swiper is unavailable
  function fallbackPlayFirstVideo() {
    const firstSlide = document.querySelector('.hero-video-slide');
    if (!firstSlide) return;
    const videoWrap = firstSlide.querySelector('.hero-video');
    const video = firstSlide.querySelector('video');
    if (!videoWrap || !video) return;
    video.muted = true;
    video.playsInline = true;
    video.setAttribute('playsinline', '');
    video.setAttribute('muted', '');
    video.setAttribute('autoplay', '');
    const startAt = (video.dataset.start ? parseFloat(video.dataset.start) : 0) || 0;
    const ready = () => {
      try { video.currentTime = startAt; } catch(e) {}
      const p = video.play();
      if (p && typeof p.catch === 'function') {
        p.catch(() => {});
      }
      // ensure blur clears
      requestAnimationFrame(() => videoWrap.classList.add('is-ready'));
    };
    if (video.readyState >= 1) ready();
    else video.addEventListener('loadedmetadata', ready, { once: true });
    try { video.load(); } catch(e) {}
  }
})();
