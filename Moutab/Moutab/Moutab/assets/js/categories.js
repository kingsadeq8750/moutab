/* =====================================================
   FEATURED CATEGORIES — Swiper + Slot Animation
===================================================== */
(function () {
  'use strict';

  /* ═══════ Slot Animation (شمارنده) ═══════ */
  function initSlotAnimation() {
    document.querySelectorAll('.slot-hover').forEach(function (el) {
      var text = el.textContent.trim();
      // هر رقم را در span مجزا می‌ریزیم
      el.innerHTML = '<div>' +
        text.split('').map(function (ch) {
          return '<span>' + (ch === ' ' ? '&nbsp;' : ch) + '</span>';
        }).join('') +
        '</div>';
    });
  }

  /* ═══════ Swiper (فقط موبایل/تبلت) ═══════ */
  function initSwiper() {
    if (typeof Swiper === 'undefined') return;

    var el = document.querySelector('.index-f-cats');
    if (!el) return;

    // در دسکتاپ از swiper استفاده نمی‌کنیم
    if (window.innerWidth >= 992) return;

    new Swiper('.index-f-cats', {
      slidesPerView: 'auto',
      spaceBetween: 0,
      freeMode: {
        enabled: true,
        sticky: true
      }
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initSlotAnimation();
    initSwiper();
  });

})();