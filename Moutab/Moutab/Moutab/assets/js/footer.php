/* =====================================================
   FOOTER — Brands Carousel
===================================================== */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    if (typeof Swiper === 'undefined') return;

    var el = document.querySelector('.footer-brands-swiper');
    if (!el) return;

    new Swiper('.footer-brands-swiper', {
      loop: true,
      slidesPerView: 'auto',
      spaceBetween: 30,
      speed: 2200,
      allowTouchMove: false,
      preventInteractionOnTransition: true,
      autoplay: {
        delay: 3500,
        disableOnInteraction: false
      },
      breakpoints: {
        0:   { spaceBetween: 24 },
        900: { spaceBetween: 40 }
      }
    });
  });
})();