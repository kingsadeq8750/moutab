/* =====================================================
   CART PAGE — AJAX qty / remove / clear / coupon
===================================================== */
(function () {
  'use strict';

  function getCsrf() {
    if (window.CART_PAGE && window.CART_PAGE.csrf) return window.CART_PAGE.csrf;
    var m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.content : '';
  }

  function toast(msg, type) {
    var t = document.createElement('div');
    t.className = 'cart-toast cart-toast-' + (type || 'success');
    t.innerHTML = '<span class="toast-icon">' + (type === 'error' ? '⚠' : '✓') +
      '</span><span>' + msg + '</span>';
    document.body.appendChild(t);
    requestAnimationFrame(function () { t.classList.add('show'); });
    setTimeout(function () {
      t.classList.remove('show');
      setTimeout(function () { t.remove(); }, 300);
    }, 2400);
  }

  /* ═══════ QTY ═══════ */
  function initQty() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.cart-qty-btn');
      if (!btn) return;
      e.preventDefault();

      var box = btn.closest('.cart-item-qty');
      var input = box ? box.querySelector('.cart-qty-input') : null;
      if (!input) return;

      var min = parseInt(input.getAttribute('min'), 10) || 1;
      var max = parseInt(input.getAttribute('max'), 10) || 99;
      var v = parseInt(input.value, 10) || min;
      var action = btn.getAttribute('data-action');

      if (action === 'increment' && v < max) v++;
      if (action === 'decrement' && v > min) v--;

      input.value = v;
      updateCart(input.getAttribute('data-cart-id'), v);
    });

    document.addEventListener('change', function (e) {
      var input = e.target.closest('.cart-qty-input');
      if (!input) return;
      var min = parseInt(input.getAttribute('min'), 10) || 1;
      var max = parseInt(input.getAttribute('max'), 10) || 99;
      var v = parseInt(input.value, 10) || min;
      if (v < min) v = min;
      if (v > max) v = max;
      input.value = v;
      updateCart(input.getAttribute('data-cart-id'), v);
    });
  }

  function updateCart(cartId, qty) {
    var body = 'action=update&cart_id=' + encodeURIComponent(cartId) + '&quantity=' + encodeURIComponent(qty);

    fetch('/cart-action.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-Token': getCsrf()
      },
      body: body
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
      if (data && data.status === 'success') {
        updateCartBadge(data.count);
        reloadPageSoftly();
      } else {
        toast((data && data.message) || 'خطا', 'error');
      }
    })
    .catch(function () {
      toast('خطای ارتباط با سرور', 'error');
    });
  }

  /* ═══════ REMOVE ═══════ */
  function initRemove() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.cart-remove');
      if (!btn) return;
      e.preventDefault();

      if (!confirm('این محصول از سبد حذف شود؟')) return;

      var cartId = btn.getAttribute('data-cart-id');
      var item = btn.closest('.cart-item');

      fetch('/cart-action.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-Token': getCsrf()
        },
        body: 'action=remove&cart_id=' + encodeURIComponent(cartId)
      })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data && data.status === 'success') {
          if (item) {
            item.style.transition = 'opacity .3s, transform .3s';
            item.style.opacity = '0';
            item.style.transform = 'translateX(30px)';
            setTimeout(function () {
              item.remove();
              if (!document.querySelector('.cart-item')) {
                window.location.reload();
              } else {
                reloadPageSoftly();
              }
            }, 300);
          }
          updateCartBadge(data.count);
          toast('محصول از سبد حذف شد', 'success');
        } else {
          toast((data && data.message) || 'خطا', 'error');
        }
      })
      .catch(function () {
        toast('خطای ارتباط با سرور', 'error');
      });
    });
  }

  /* ═══════ CLEAR ═══════ */
  function initClear() {
    var btn = document.getElementById('clearCart');
    if (!btn) return;

    btn.addEventListener('click', function () {
      if (!confirm('کل سبد خرید خالی شود؟')) return;

      fetch('/cart-action.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-Token': getCsrf()
        },
        body: 'action=clear'
      })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data && data.status === 'success') {
          window.location.reload();
        }
      })
      .catch(function () {});
    });
  }
/* ═══════ COUPON ═══════ */
function initCoupon() {
  var applyBtn  = document.getElementById('couponApply');
  var removeBtn = document.getElementById('couponRemove');
  var input     = document.getElementById('couponInput');

  /* ─── اعمال کد ─── */
  if (applyBtn && input) {
    applyBtn.addEventListener('click', function () {
      var code = (input.value || '').trim();
      if (!code) {
        toast('کد تخفیف را وارد کنید', 'error');
        return;
      }

      applyBtn.disabled = true;
      applyBtn.textContent = '...';

      fetch('/cart-action.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-Token': getCsrf()
        },
        body: 'action=coupon&code=' + encodeURIComponent(code)
      })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data && data.status === 'success') {
          toast(data.message || 'کد تخفیف اعمال شد', 'success');
          setTimeout(function () { window.location.reload(); }, 500);
        } else {
          toast((data && data.message) || 'کد نامعتبر است', 'error');
          applyBtn.disabled = false;
          applyBtn.textContent = 'اعمال';
        }
      })
      .catch(function () {
        toast('خطای ارتباط با سرور', 'error');
        applyBtn.disabled = false;
        applyBtn.textContent = 'اعمال';
      });
    });

    /* Enter برای اعمال */
    input.addEventListener('keypress', function (e) {
      if (e.key === 'Enter') {
        e.preventDefault();
        applyBtn.click();
      }
    });

    /* uppercase خودکار */
    input.addEventListener('input', function () {
      input.value = input.value.toUpperCase().replace(/\s+/g, '');
    });
  }

  /* ─── حذف کد ─── */
  if (removeBtn) {
    removeBtn.addEventListener('click', function () {
      if (!confirm('کد تخفیف حذف شود؟')) return;

      fetch('/cart-action.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-Token': getCsrf()
        },
        body: 'action=coupon&remove=1'
      })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data && data.status === 'success') {
          toast('کد تخفیف حذف شد', 'success');
          setTimeout(function () { window.location.reload(); }, 400);
        }
      })
      .catch(function () {});
    });
  }
}
  /* ═══════ HELPERS ═══════ */
  function updateCartBadge(count) {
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

  function reloadPageSoftly() {
    setTimeout(function () {
      window.location.reload();
    }, 400);
  }

  /* ═══════ INIT ═══════ */
  document.addEventListener('DOMContentLoaded', function () {
    initQty();
    initRemove();
    initClear();
    initCoupon();
  });

})();