/* =====================================================
   PRODUCT PAGE
   - Gallery (Swiper + Thumbs) — با فیکس انیمیشن اولیه
   - Tabs
   - Quantity box
   - Add to cart
   - Related products
===================================================== */
(function () {
  'use strict';

  /* ═══════════════════════════════════════════════════════
     1) GALLERY — با فیکس مشکل بزرگ شدن اولیه
  ═══════════════════════════════════════════════════════ */
  function initGallery() {
    if (typeof Swiper === 'undefined') return;

    var mainEl = document.querySelector('#galleryMain');
    var thumbsEl = document.querySelector('#galleryThumbs');
    if (!mainEl) return;

    /* ───── منتظر لود کامل عکس‌ها می‌مانیم ───── */
    var images = mainEl.querySelectorAll('img');
    var total = images.length;
    var loaded = 0;

    function whenReady() {
      var thumbsSwiper = null;

      /* thumbs swiper */
      if (thumbsEl) {
        thumbsSwiper = new Swiper('#galleryThumbs', {
          slidesPerView: 'auto',
          spaceBetween: 10,
          watchSlidesProgress: true,
          freeMode: true,
          speed: 0,
          observer: true,
          observeParents: true,
          resizeObserver: false
        });
      }

      /* main swiper */
      new Swiper('#galleryMain', {
        spaceBetween: 10,
        speed: 400,
        effect: 'slide',
        observer: true,
        observeParents: true,
        resizeObserver: false,
        watchOverflow: true,
        navigation: {
          nextEl: '.gallery-next',
          prevEl: '.gallery-prev'
        },
        thumbs: thumbsSwiper ? { swiper: thumbsSwiper } : undefined,
        on: {
          init: function () {
            var self = this;

            /* بعد از دو فریم، کلاس ready را اضافه کن
               تا transition برگردد بدون انیمیشن اولیه */
            requestAnimationFrame(function () {
              requestAnimationFrame(function () {
                mainEl.classList.add('gallery-ready');
                self.update();
              });
            });
          }
        }
      });
    }

    /* اگر عکسی نداشتیم، مستقیم راه‌اندازی کن */
    if (total === 0) {
      whenReady();
      return;
    }

    images.forEach(function (img) {
      if (img.complete && img.naturalWidth > 0) {
        loaded++;
        if (loaded === total) whenReady();
      } else {
        img.addEventListener('load', function () {
          loaded++;
          if (loaded === total) whenReady();
        });
        img.addEventListener('error', function () {
          loaded++;
          if (loaded === total) whenReady();
        });
      }
    });
  }

  /* ═══════════════════════════════════════════════════════
     2) TABS
  ═══════════════════════════════════════════════════════ */
  function initTabs() {
    var btns = document.querySelectorAll('.tab-btn');
    var panels = document.querySelectorAll('.tab-panel');
    if (!btns.length) return;

    btns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var target = btn.getAttribute('data-tab');

        btns.forEach(function (b) { b.classList.remove('active'); });
        panels.forEach(function (p) { p.classList.remove('active'); });

        btn.classList.add('active');
        var panel = document.querySelector('.tab-panel[data-panel="' + target + '"]');
        if (panel) panel.classList.add('active');
      });
    });
  }

  /* ═══════════════════════════════════════════════════════
     3) QUANTITY BOX
  ═══════════════════════════════════════════════════════ */
  function initQty() {
    document.querySelectorAll('.qty-box').forEach(function (box) {
      var input = box.querySelector('.qty-input');
      var minus = box.querySelector('.qty-minus');
      var plus  = box.querySelector('.qty-plus');
      if (!input) return;

      var min = parseInt(input.getAttribute('min'), 10) || 1;
      var max = parseInt(input.getAttribute('max'), 10) || 99;

      minus?.addEventListener('click', function () {
        var v = parseInt(input.value, 10) || min;
        if (v > min) input.value = v - 1;
      });

      plus?.addEventListener('click', function () {
        var v = parseInt(input.value, 10) || min;
        if (v < max) input.value = v + 1;
      });

      input.addEventListener('input', function () {
        var v = parseInt(input.value, 10);
        if (isNaN(v) || v < min) input.value = min;
        else if (v > max) input.value = max;
      });
    });
  }

  /* ═══════════════════════════════════════════════════════
     4) HELPERS — CSRF + Badge + Toast
  ═══════════════════════════════════════════════════════ */
  function getCsrf() {
    var m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.content : '';
  }

  function setCartBadge(count) {
    var badge = document.querySelector('.cart-badge');
    var cartBtn = document.querySelector('.cart-btn');

    if (!badge && cartBtn && count > 0) {
      badge = document.createElement('span');
      badge.className = 'cart-badge';
      cartBtn.appendChild(badge);
    }
    if (badge) {
      badge.textContent = count > 99 ? '99+' : count;
      if (count <= 0) badge.remove();
    }
  }

  function showToast(msg, type) {
    var t = document.createElement('div');
    t.className = 'cart-toast cart-toast-' + (type || 'success');
    t.innerHTML =
      '<span class="toast-icon">' +
      (type === 'error' ? '⚠' : '✓') +
      '</span><span>' + msg + '</span>';

    document.body.appendChild(t);

    requestAnimationFrame(function () {
      t.classList.add('show');
    });

    setTimeout(function () {
      t.classList.remove('show');
      setTimeout(function () { t.remove(); }, 300);
    }, 2600);
  }

  /* ═══════════════════════════════════════════════════════
     5) ADD TO CART (AJAX)
  ═══════════════════════════════════════════════════════ */
  function initProductForm() {
    var form = document.querySelector('.product-form');
    if (!form) return;

    var btn = form.querySelector('.add-to-cart-btn');
    if (!btn || btn.disabled) return;

    form.addEventListener('submit', function (e) {
      e.preventDefault();

      var original = btn.innerHTML;
      var fd = new FormData(form);

      btn.disabled = true;
      btn.innerHTML =
        '<span class="cta-spinner"></span><span>در حال افزودن...</span>';

      fetch('/cart-action.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-Token': getCsrf()
        },
        body: fd
      })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data && data.status === 'success') {
          btn.innerHTML =
            '<svg viewBox="0 0 24 24" width="20" height="20">' +
            '<path d="m5 12 5 5L20 7" fill="none" stroke="currentColor" ' +
            'stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>' +
            '</svg><span>به سبد اضافه شد</span>';
          btn.style.background = '#27ae60';

          if (typeof data.count !== 'undefined') {
            setCartBadge(parseInt(data.count, 10));
          }

          showToast('محصول به سبد خرید اضافه شد', 'success');

          setTimeout(function () {
            btn.disabled = false;
            btn.innerHTML = original;
            btn.style.background = '';
          }, 1800);
        } else {
          throw new Error((data && data.message) || 'خطا');
        }
      })
      .catch(function (err) {
        btn.disabled = false;
        btn.innerHTML = original;
        showToast(err.message || 'خطا در افزودن به سبد', 'error');
      });
    });
  }

  /* ═══════════════════════════════════════════════════════
     6) RELATED PRODUCTS SWIPER
  ═══════════════════════════════════════════════════════ */
  function initRelated() {
    if (typeof Swiper === 'undefined') return;

    var el = document.querySelector('.related-swiper');
    if (!el) return;

    new Swiper('.related-swiper', {
      slidesPerView: 1.15,
      spaceBetween: 12,
      grabCursor: true,
      speed: 500,
      watchOverflow: true,
      navigation: {
        nextEl: '.rel-next',
        prevEl: '.rel-prev'
      },
      breakpoints: {
        480: { slidesPerView: 2, spaceBetween: 14 },
        768: { slidesPerView: 3, spaceBetween: 16 },
        992: { slidesPerView: 4, spaceBetween: 18 }
      }
    });
  }

  /* ═══════════════════════════════════════════════════════
     7) INIT ALL
  ═══════════════════════════════════════════════════════ */
  document.addEventListener('DOMContentLoaded', function () {
    initGallery();
    initTabs();
    initQty();
    initProductForm();
    initRelated();
  });

})();