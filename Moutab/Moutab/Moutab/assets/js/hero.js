/* =====================================================
   MAIN CAROUSEL — Swiper
===================================================== */
(function () {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    if (typeof Swiper === 'undefined') {
      console.warn('Swiper لود نشده');
      return;
    }
    var carousel = document.querySelector('.main-carousel');
    if (!carousel) return;

    new Swiper('.main-carousel', {
      loop: true,
      slidesPerView: "auto",
      centeredSlides: true,
      speed: 900,
      spaceBetween: 0,
      autoplay: {
        delay: 5000,
        disableOnInteraction: false,
        pauseOnMouseEnter: true
      },
      pagination: {
        el: '.main-carousel-pagination',
        clickable: true
      }
    });
  });
})();


/* =====================================================
   📱 فعال‌سازی هاور با لمس در موبایل/تبلت
===================================================== */
(function () {
  'use strict';

  // فقط در دستگاه‌های لمسی (بدون hover واقعی)
  var isTouch = window.matchMedia('(hover: none)').matches;
  if (!isTouch) return;

  document.addEventListener('DOMContentLoaded', function () {
    var cards = document.querySelectorAll('.i-card');

    cards.forEach(function (card) {
      var link = card.querySelector('.card-link');
      if (!link) return;

      // با اولین لمس: فقط هاور باز بشه، به لینک نره
      link.addEventListener('click', function (e) {
        if (!card.classList.contains('is-touched')) {
          e.preventDefault();
          e.stopPropagation();

          // بستن بقیه کارت‌ها
          document.querySelectorAll('.i-card.is-touched').forEach(function (c) {
            if (c !== card) c.classList.remove('is-touched');
          });

          // باز کردن این کارت
          card.classList.add('is-touched');
        }
        // اگر قبلاً لمس شده بود، اجازه بده لینک باز بشه
      }, true);
    });

    // بستن هاور با لمس جای دیگه
    document.addEventListener('click', function (e) {
      if (!e.target.closest('.i-card')) {
        document.querySelectorAll('.i-card.is-touched').forEach(function (c) {
          c.classList.remove('is-touched');
        });
      }
    });
  });
})();


/* =====================================================
   🛒 افزودن به سبد خرید
===================================================== */
function addToCart(btn, ev) {
  if (ev) { ev.preventDefault(); ev.stopPropagation(); }
  if (!btn) return;
  if (btn.classList.contains('is-added') || btn.classList.contains('is-loading')) return;

  var productId = btn.dataset.productId;
  var originalHTML = btn.innerHTML;

  if (!productId) {
    console.warn('شناسه محصول یافت نشد');
    return;
  }

  btn.classList.add('is-loading');
  btn.innerHTML = '<span>...</span>';

  fetch('/ajax/add-to-cart.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ product_id: productId, qty: 1 })
  })
    .then(function (r) { return r.json(); })
    .then(function (data) {
      btn.classList.remove('is-loading');

      if (data && data.success) {
        btn.classList.add('is-added');
        btn.innerHTML =
          '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" ' +
          'stroke="currentColor" stroke-width="2.5" stroke-linecap="round" ' +
          'stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>' +
          '<span>اضافه شد</span>';

        if (typeof window.updateCartCount === 'function' && data.count != null) {
          window.updateCartCount(data.count);
        }

        document.dispatchEvent(new CustomEvent('cart:added', {
          detail: { productId: productId, data: data }
        }));

        setTimeout(function () {
          btn.classList.remove('is-added');
          btn.innerHTML = originalHTML;
        }, 2500);

      } else {
        btn.innerHTML = '<span>' + (data && data.message ? data.message : 'خطا') + '</span>';
        setTimeout(function () { btn.innerHTML = originalHTML; }, 1800);
      }
    })
    .catch(function (err) {
      btn.classList.remove('is-loading');
      console.error('addToCart error:', err);
      btn.innerHTML = '<span>خطای شبکه</span>';
      setTimeout(function () { btn.innerHTML = originalHTML; }, 1800);
    });
}