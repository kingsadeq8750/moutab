/* =====================================================
   REVIEWS — Swiper Carousel
===================================================== */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    if (typeof Swiper === 'undefined') return;

    var el = document.querySelector('.reviews-swiper');
    if (!el) return;

    new Swiper('.reviews-swiper', {
      slidesPerView: 1,
      spaceBetween: 16,
      loop: true,
      grabCursor: true,
      watchOverflow: true,
      autoplay: {
        delay: 5500,
        disableOnInteraction: false,
        pauseOnMouseEnter: true
      },
      navigation: {
        nextEl: '.rv-next',
        prevEl: '.rv-prev'
      },
      pagination: {
        el: '.reviews-pagination',
        clickable: true
      },
      breakpoints: {
        0:   { slidesPerView: 1.1, spaceBetween: 12 },
        480: { slidesPerView: 1.6, spaceBetween: 14 },
        640: { slidesPerView: 2,   spaceBetween: 16 },
        900: { slidesPerView: 3,   spaceBetween: 18 },
        1200:{ slidesPerView: 3.4, spaceBetween: 20 }
      }
    });
  });
})();