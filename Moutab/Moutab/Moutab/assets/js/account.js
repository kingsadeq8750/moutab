/* =====================================================
   ACCOUNT PAGE
   - Profile update (AJAX)
   - Addresses CRUD (AJAX)
===================================================== */
(function () {
  'use strict';

  function getCsrf() {
    if (window.ACCOUNT_PAGE && window.ACCOUNT_PAGE.csrf) return window.ACCOUNT_PAGE.csrf;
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

  /* ═══════ PROFILE ═══════ */
  function initProfile() {
    var form = document.getElementById('profileForm');
    if (!form) return;

    var btn = document.getElementById('profileSaveBtn');
    var alertBox = document.getElementById('profileAlert');

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (alertBox) alertBox.style.display = 'none';

      var original = btn.innerHTML;
      btn.disabled = true;
      btn.innerHTML = '<span class="cta-spinner"></span> در حال ذخیره...';

      fetch('/api/account-update.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-Token': getCsrf()
        },
        body: new FormData(form)
      })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data && data.status === 'success') {
          if (alertBox) {
            alertBox.className = 'form-alert success';
            alertBox.textContent = data.message || 'اطلاعات با موفقیت ذخیره شد.';
            alertBox.style.display = 'block';
          }
          toast('اطلاعات ذخیره شد', 'success');
          setTimeout(function () { window.location.reload(); }, 1200);
        } else {
          throw new Error((data && data.message) || 'خطا در ذخیره');
        }
      })
      .catch(function (err) {
        if (alertBox) {
          alertBox.className = 'form-alert error';
          alertBox.textContent = err.message || 'خطا در ذخیره اطلاعات';
          alertBox.style.display = 'block';
        }
        toast(err.message || 'خطا', 'error');
      })
      .finally(function () {
        btn.disabled = false;
        btn.innerHTML = original;
      });
    });
  }

  /* ═══════ ADDRESSES ═══════ */
  function initAddresses() {
    var modal     = document.getElementById('addressModal');
    var overlay   = document.getElementById('addressModalOverlay');
    var closeBtn  = document.getElementById('addressModalClose');
    var cancelBtn = document.getElementById('addressCancelBtn');
    var addBtn    = document.getElementById('addAddressBtn');
    var addBtn2   = document.getElementById('addAddressBtn2');
    var modalTitle= document.getElementById('addressModalTitle');
    var form      = document.getElementById('addressForm');
    var alertBox  = document.getElementById('addressAlert');
    var saveBtn   = document.getElementById('addressSaveBtn');

    if (!modal || !form) return;

    function openModal(data) {
      data = data || {};

      document.getElementById('addrId').value        = data.id        || '';
      document.getElementById('addrTitle').value     = data.title     || '';
      document.getElementById('addrFullName').value  = data.full_name || '';
      document.getElementById('addrPhone').value     = data.phone     || '';
      document.getElementById('addrProvince').value  = data.province  || '';
      document.getElementById('addrCity').value      = data.city      || '';
      document.getElementById('addrAddress').value   = data.address   || '';
      document.getElementById('addrPostal').value    = data.postal_code || '';
      document.getElementById('addrDefault').checked = !!(parseInt(data.is_default, 10));

      modalTitle.textContent = data.id ? 'ویرایش آدرس' : 'افزودن آدرس جدید';
      if (alertBox) alertBox.style.display = 'none';

      modal.classList.add('is-open');
      document.body.style.overflow = 'hidden';
    }

    function closeModal() {
      modal.classList.remove('is-open');
      document.body.style.overflow = '';
    }

    addBtn?.addEventListener('click', function () { openModal({}); });
    addBtn2?.addEventListener('click', function () { openModal({}); });
    closeBtn?.addEventListener('click', closeModal);
    cancelBtn?.addEventListener('click', closeModal);
    overlay?.addEventListener('click', closeModal);

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && modal.classList.contains('is-open')) closeModal();
    });

    /* Edit */
    document.addEventListener('click', function (e) {
      var editBtn = e.target.closest('[data-edit-address]');
      if (!editBtn) return;
      e.preventDefault();

      var id = editBtn.getAttribute('data-edit-address');
      fetch('/api/account-address.php?action=get&id=' + encodeURIComponent(id), {
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data && data.status === 'success' && data.address) {
          openModal(data.address);
        } else {
          toast('خطا در بارگذاری آدرس', 'error');
        }
      })
      .catch(function () { toast('خطای ارتباط', 'error'); });
    });

    /* Delete */
    document.addEventListener('click', function (e) {
      var delBtn = e.target.closest('[data-delete-address]');
      if (!delBtn) return;
      e.preventDefault();

      if (!confirm('این آدرس حذف شود؟')) return;

      var id = delBtn.getAttribute('data-delete-address');

      fetch('/api/account-address.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-Token': getCsrf()
        },
        body: 'action=delete&id=' + encodeURIComponent(id)
      })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data && data.status === 'success') {
          toast('آدرس حذف شد', 'success');
          setTimeout(function () { window.location.reload(); }, 800);
        } else {
          toast((data && data.message) || 'خطا', 'error');
        }
      })
      .catch(function () { toast('خطای ارتباط', 'error'); });
    });

    /* Save */
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (alertBox) alertBox.style.display = 'none';

      var original = saveBtn.innerHTML;
      saveBtn.disabled = true;
      saveBtn.innerHTML = 'در حال ذخیره...';

      fetch('/api/account-address.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-Token': getCsrf()
        },
        body: new FormData(form)
      })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data && data.status === 'success') {
          toast(data.message || 'آدرس ذخیره شد', 'success');
          closeModal();
          setTimeout(function () { window.location.reload(); }, 900);
        } else {
          throw new Error((data && data.message) || 'خطا در ذخیره');
        }
      })
      .catch(function (err) {
        if (alertBox) {
          alertBox.className = 'form-alert error';
          alertBox.textContent = err.message || 'خطا';
          alertBox.style.display = 'block';
        }
      })
      .finally(function () {
        saveBtn.disabled = false;
        saveBtn.innerHTML = original;
      });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    initProfile();
    initAddresses();
  });

})();