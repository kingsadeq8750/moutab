/* =====================================================
   PRODUCTS LIST PAGE
   - Sidebar mobile toggle
   - Grid/List view
   - Add to cart AJAX
===================================================== */
(function () {
  'use strict';

  /* ═══════ SIDEBAR موبایل ═══════ */
  function initSidebar() {
    var sidebar = document.getElementById('plSidebar');
    var toggle  = document.getElementById('filterToggle');
    var close   = document.getElementById('sidebarClose');
    var overlay = document.getElementById('sidebarOverlay');
    if (!sidebar) return;

    function openSidebar() {
      sidebar.classList.add('is-open');
      overlay?.classList.add('is-open');
      document.body.style.overflow = 'hidden';
    }

    function closeSidebar() {
      sidebar.classList.remove('is-open');
      overlay?.classList.remove('is-open');
      document.body.style.overflow = '';
    }

    toggle?.addEventListener('click', openSidebar);
    close?.addEventListener('click', closeSidebar);
    overlay?.addEventListener('click', closeSidebar);

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeSidebar();
    });
  }

  /* ═══════ GRID / LIST VIEW ═══════ */
  function initViewToggle() {
    var grid = document.getElementById('plGrid');
    var btns = document.querySelectorAll('.view-btn');
    if (!grid || !btns.length) return;

    /* خواندن ترجیح کاربر از localStorage */
    var saved = null;
    try { saved = localStorage.getItem('products-view'); } catch (e) {}

    if (saved === 'list') {
      grid.classList.add('view-list');
      btns.forEach(function (b) {
        b.classList.toggle('active', b.getAttribute('data-view') === 'list');
      });
    }

    btns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var view = btn.getAttribute('data-view');

        btns.forEach(function (b) { b.classList.remove('active'); });
        btn.classList.add('active');

        if (view === 'list') {
          grid.classList.add('view-list');
        } else {
          grid.classList.remove('view-list');
        }

        try { localStorage.setItem('products-view', view); } catch (e) {}
      });
    });
  }

  /* ═══════ HELPERS ═══════ */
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
    requestAnimationFrame(function () { t.classList.add('show'); });

    setTimeout(function () {
      t.classList.remove('show');
      setTimeout(function () { t.remove(); }, 300);
    }, 2600);
  }

  /* ═══════ ADD TO CART ═══════ */
  function initAddToCart() {
    document.addEventListener('click', function (e) {
      var btn = e.target.closest('.pl-add-btn[data-add-cart]');
      if (!btn || btn.disabled) return;
      e.preventDefault();

      var id = btn.getAttribute('data-add-cart');
      var original = btn.innerHTML;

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
          btn.innerHTML =
            '<svg viewBox="0 0 24 24" width="16" height="16">' +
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
            btn.innerHTML = original;
          }, 1600);
        } else {
          throw new Error((data && data.message) || 'خطا');
        }
      })
      .catch(function (err) {
        btn.disabled = false;
        btn.classList.remove('is-loading');
        btn.innerHTML = original;
        showToast(err.message || 'خطا در افزودن به سبد', 'error');
      });
    });
  }

  /* ═══════ INIT ═══════ */
  document.addEventListener('DOMContentLoaded', function () {
    initSidebar();
    initViewToggle();
    initAddToCart();
  });

})();