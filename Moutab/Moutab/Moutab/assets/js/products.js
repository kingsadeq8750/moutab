/* =====================================================
   LATEST PRODUCTS — Add to Cart
===================================================== */
(function () {
  'use strict';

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
    t.innerHTML = '<span class="toast-icon">' +
      (type === 'error' ? '⚠' : '✓') +
      '</span><span>' + msg + '</span>';
    document.body.appendChild(t);

    requestAnimationFrame(function () { t.classList.add('show'); });

    setTimeout(function () {
      t.classList.remove('show');
      setTimeout(function () { t.remove(); }, 300);
    }, 2600);
  }

  function addToCart(btn) {
    var id = btn.getAttribute('data-add-cart');
    if (!id || btn.disabled) return;

    var originalHTML = btn.innerHTML;
    btn.disabled = true;
    btn.classList.add('is-loading');

    fetch('/cart-action.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-Token': getCsrf()
      },
      body: 'action=add&product_id=' + encodeURIComponent(id) + '&quantity=1'
    })
    .then(function (r) { return r.json(); })
    .then(function (data) {
      if (data && data.status === 'success') {
        btn.classList.remove('is-loading');
        btn.classList.add('is-done');
        btn.innerHTML = '<svg viewBox="0 0 24 24" width="16" height="16">' +
          '<path d="m5 12 5 5L20 7" fill="none" stroke="currentColor" ' +
          'stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>' +
          '<span>اضافه شد</span>';

        if (typeof data.count !== 'undefined') {
          setCartBadge(parseInt(data.count, 10));
        }

        showToast('محصول به سبد خرید اضافه شد', 'success');

        setTimeout(function () {
          btn.classList.remove('is-done');
          btn.disabled = false;
          btn.innerHTML = originalHTML;
        }, 1600);
      } else {
        throw new Error((data && data.message) || 'خطا');
      }
    })
    .catch(function (err) {
      btn.disabled = false;
      btn.classList.remove('is-loading');
      btn.innerHTML = originalHTML;
      showToast(err.message || 'خطا در افزودن به سبد', 'error');
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.add-to-cart[data-add-cart]');
      if (!btn) return;
      e.preventDefault();
      addToCart(btn);
    });
  });
})();