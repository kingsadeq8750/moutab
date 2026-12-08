/* =====================================================
   THEME — Light/Dark Toggle (Single Source of Truth)
===================================================== */
(function () {
  'use strict';

  var STORAGE_KEY = 'site-theme';
  var root = document.documentElement;

  /* ───── اعمال تم ───── */
  function applyTheme(theme) {
    if (theme !== 'dark' && theme !== 'light') theme = 'light';
    root.setAttribute('data-theme', theme);
    try { localStorage.setItem(STORAGE_KEY, theme); } catch (e) {}

    document.querySelectorAll('#themeToggle').forEach(function (btn) {
      btn.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
    });
  }

  /* ───── خواندن تم اولیه ───── */
  function initTheme() {
    var saved = null;
    try { saved = localStorage.getItem(STORAGE_KEY); } catch (e) {}

    if (saved === 'dark' || saved === 'light') {
      applyTheme(saved);
      return;
    }

    var prefersDark = window.matchMedia &&
      window.matchMedia('(prefers-color-scheme: dark)').matches;

    applyTheme(prefersDark ? 'dark' : 'light');
  }

  /* ───── بایند دکمه‌ها ───── */
  function bindToggles() {
    document.querySelectorAll('#themeToggle').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        var current = root.getAttribute('data-theme');
        applyTheme(current === 'dark' ? 'light' : 'dark');
      });
    });
  }

  /* ───── اجرا ───── */
  // تم رو بلافاصله اعمال کن (جلوگیری از FOUC)
  initTheme();

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bindToggles);
  } else {
    bindToggles();
  }
})();