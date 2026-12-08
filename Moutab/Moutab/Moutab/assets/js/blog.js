/* =====================================================
   BLOG — Swiper Carousel
===================================================== */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    if (typeof Swiper === 'undefined') return;

    var el = document.querySelector('.blog-swiper');
    if (!el) return;

    new Swiper('.blog-swiper', {
      slidesPerView: 'auto',
      spaceBetween: 16,
      freeMode: {
        enabled: true,
        sticky: true
      },
      grabCursor: true,
      breakpoints: {
        0:   { spaceBetween: 12 },
        480: { spaceBetween: 14 },
        900: { spaceBetween: 18 }
      }
    });
  });
})();