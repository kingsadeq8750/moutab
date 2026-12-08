/* =====================================================
   MENU — منوی موبایل + Dropdown + جستجو
===================================================== */
(function () {
  'use strict';

  function initMenu() {
    var toggle  = document.getElementById('menuToggle');
    var menu    = document.getElementById('mobileMenu');
    var overlay = document.getElementById('menuOverlay');
    var closeBtn= document.getElementById('mobileClose');
    var body    = document.body;

    if (!toggle || !menu) return;

    /* ───── باز کردن ───── */
    function openMenu() {
      menu.classList.add('is-open');
      overlay && overlay.classList.add('is-open');
      toggle.classList.add('is-active');
      toggle.setAttribute('aria-expanded', 'true');
      menu.setAttribute('aria-hidden', 'false');
      body.classList.add('menu-open');
    }

    /* ───── بستن ───── */
    function closeMenu() {
      menu.classList.remove('is-open');
      overlay && overlay.classList.remove('is-open');
      toggle.classList.remove('is-active');
      toggle.setAttribute('aria-expanded', 'false');
      menu.setAttribute('aria-hidden', 'true');
      body.classList.remove('menu-open');
    }

    /* ───── Toggle (همبرگر) ───── */
    toggle.addEventListener('click', function (e) {
      e.preventDefault();
      e.stopPropagation();
      if (menu.classList.contains('is-open')) closeMenu();
      else openMenu();
    });

    /* ───── دکمه بستن (×) ───── */
    if (closeBtn) {
      closeBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        closeMenu();
      });
    }

    /* ───── بستن با overlay ───── */
    overlay && overlay.addEventListener('click', closeMenu);

    /* ───── بستن با ESC ───── */
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && menu.classList.contains('is-open')) {
        closeMenu();
      }
    });

    /* ───── بستن با کلیک روی لینک‌ها ───── */
    menu.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', function () {
        setTimeout(closeMenu, 150);
      });
    });

    /* ───── زیرمنوی آکاردئونی ───── */
    menu.querySelectorAll('.mobile-drop-toggle').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        var parent = btn.closest('.mobile-drop');
        if (!parent) return;

        var isOpen = parent.classList.contains('is-open');

        menu.querySelectorAll('.mobile-drop.is-open').forEach(function (other) {
          if (other !== parent) {
            other.classList.remove('is-open');
            var otherBtn = other.querySelector('.mobile-drop-toggle');
            otherBtn && otherBtn.setAttribute('aria-expanded', 'false');
          }
        });

        parent.classList.toggle('is-open', !isOpen);
        btn.setAttribute('aria-expanded', String(!isOpen));
      });
    });

    /* ───── بستن خودکار در resize ───── */
    window.addEventListener('resize', function () {
      if (window.innerWidth > 900 && menu.classList.contains('is-open')) {
        closeMenu();
      }
    });
  }

  /* ═══ INIT ═══ */
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMenu);
  } else {
    initMenu();
  }
})();