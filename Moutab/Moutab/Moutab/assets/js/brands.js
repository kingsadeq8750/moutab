/* =====================================================
   BRANDS — Swiper Carousel
===================================================== */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    if (typeof Swiper === 'undefined') return;

    var el = document.querySelector('.brands-swiper');
    if (!el) return;

    new Swiper('.brands-swiper', {
      slidesPerView: 'auto',
      spaceBetween: 12,
      freeMode: {
        enabled: true,
        sticky: true
      },
      grabCursor: true,
      breakpoints: {
        0:   { slidesPerView: 2.5, spaceBetween: 10 },
        480: { slidesPerView: 3.5, spaceBetween: 12 },
        640: { slidesPerView: 4.5, spaceBetween: 12 },
        900: { slidesPerView: 6,   spaceBetween: 14 },
        1200:{ slidesPerView: 8,   spaceBetween: 16 }
      }
    });
  });
})();