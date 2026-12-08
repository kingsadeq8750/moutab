/* =====================================================
   AUTH — Login + Signup + Verify + Forgot + Reset
   نسخه‌ی اصلاح‌شده: بدون data-bound bug
===================================================== */
(function () {
  'use strict';

  console.log('🚀 auth.js loaded');

  /* ═══════ HELPERS ═══════ */
  function getCsrf() {
    if (window.AUTH_PAGE && window.AUTH_PAGE.csrf) return window.AUTH_PAGE.csrf;
    var m = document.querySelector('meta[name="csrf-token"]');
    return m ? m.content : '';
  }

  function toEnglish(str) {
    if (!str) return '';
    return String(str)
      .replace(/[۰-۹]/g, function (c) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf(c); })
      .replace(/[٠-٩]/g, function (c) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(c); });
  }

  function normalizePhone(p) {
    var v = toEnglish(p).replace(/\D/g, '');
    if (v.startsWith('0098')) v = v.substring(4);
    else if (v.startsWith('+98')) v = v.substring(3);
    else if (v.startsWith('98') && v.length === 12) v = v.substring(2);
    if (v.startsWith('9') && v.length === 10) v = '0' + v;
    return v;
  }

  function isValidPhone(p) { return /^09\d{9}$/.test(normalizePhone(p)); }
  function isValidEmail(e) { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(e); }
  function isValidPassword(p) {
    if (!p || p.length < 8) return false;
    return /[a-zA-Z]/.test(p) && /\d/.test(p);
  }

  function showErr(id, msg) {
    var f = document.getElementById(id);
    var e = document.getElementById(id + '-error');
    if (f) f.classList.add('error');
    if (e) { e.textContent = msg; e.style.display = 'block'; }
  }

  function clearErr(id) {
    var f = document.getElementById(id);
    var e = document.getElementById(id + '-error');
    if (f) f.classList.remove('error');
    if (e) { e.textContent = ''; e.style.display = 'none'; }
  }

  function showAlert(boxId, msg, type) {
    var a = document.getElementById(boxId);
    if (!a) return;
    a.className = 'form-alert ' + (type || 'error');
    a.textContent = msg;
    a.style.display = 'block';
    try { a.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); } catch (e) {}
  }

  function clearAlert(boxId) {
    var a = document.getElementById(boxId);
    if (a) { a.style.display = 'none'; a.textContent = ''; }
  }

  function refreshCaptcha(imgId) {
    var img = document.getElementById(imgId);
    if (img) img.src = '/auth/captcha.php?t=' + Date.now();
  }

  /* ═══════ PASSWORD TOGGLES ═══════ */
  function initPasswordToggles() {
    document.querySelectorAll('.toggle-password').forEach(function (btn) {
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        var wrapper = btn.closest('.password-wrapper');
        if (!wrapper) return;
        var input = wrapper.querySelector('input');
        if (!input) return;
        input.type = input.type === 'password' ? 'text' : 'password';
        btn.classList.toggle('visible');
      });
    });
  }

  /* ═══════ CAPTCHA CLICK ═══════ */
  function initCaptchaClick() {
    ['captchaImage', 'signupCaptchaImage'].forEach(function (id) {
      var img = document.getElementById(id);
      if (!img) return;
      img.style.cursor = 'pointer';
      img.addEventListener('click', function () {
        refreshCaptcha(id);
        var inputId = id === 'signupCaptchaImage' ? 'signup-captcha' : 'captcha';
        var input = document.getElementById(inputId);
        if (input) input.value = '';
      });
    });
  }

  /* ═══════ LOGIN ═══════ */
  function initLogin() {
    var form = document.getElementById('loginForm');
    if (!form) return;

    console.log('✅ initLogin: form found');

    var input = document.getElementById('login-input');
    var pass  = document.getElementById('password');
    var cap   = document.getElementById('captcha');
    var btn   = document.getElementById('loginBtn');
    if (!input || !pass || !cap || !btn) {
      console.error('❌ Login fields missing:', {
        input: !!input, pass: !!pass, cap: !!cap, btn: !!btn
      });
      return;
    }

    function valid() {
      var v = input.value.trim();
      var p = pass.value;
      var c = cap.value.trim();
      var okV = v !== '' && (isValidPhone(v) || isValidEmail(v));
      return okV && p.length >= 4 && c.length === 5;
    }

    function upd() { btn.disabled = !valid(); }

    input.addEventListener('input', function () { clearErr('login-input'); upd(); });
    pass.addEventListener('input', function () { clearErr('password'); upd(); });
    cap.addEventListener('input', function (e) {
      e.target.value = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 5);
      clearErr('captcha');
      upd();
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      console.log('🔵 LOGIN SUBMIT');

      clearAlert('formAlert');

      if (!isValidPhone(input.value) && !isValidEmail(input.value)) {
        showErr('login-input', 'شماره موبایل یا ایمیل را درست وارد کنید');
        return;
      }
      if (pass.value.length < 4) {
        showErr('password', 'رمز عبور را وارد کنید');
        return;
      }
      if (cap.value.length !== 5) {
        showErr('captcha', 'کد امنیتی ۵ کاراکتری را کامل وارد کنید');
        return;
      }

      btn.disabled = true;
      btn.classList.add('is-loading');
      var span = btn.querySelector('span');
      if (span) span.textContent = 'در حال ورود...';

      var fd = new FormData(form);
      var loginVal = input.value.trim();
      fd.set('login', loginVal.includes('@') ? loginVal : normalizePhone(loginVal));

      fetch('/api/login-process.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': getCsrf() },
        body: fd
      })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        console.log('📥 LOGIN response:', data);
        if (data && data.status === 'success') {
          showAlert('formAlert', 'ورود موفق! در حال انتقال...', 'success');
          setTimeout(function () {
            window.location.href = data.redirect || '/auth/account.php';
          }, 800);
        } else {
          var msg = (data && data.message) || 'خطا در ورود';
          if (data && data.field && data.field !== 'general') showErr(data.field, msg);
          else showAlert('formAlert', msg, 'error');

          refreshCaptcha('captchaImage');
          cap.value = '';
          btn.disabled = false;
          btn.classList.remove('is-loading');
          if (span) span.textContent = 'ورود به حساب';
          upd();
        }
      })
      .catch(function (err) {
        console.error('❌ LOGIN fetch error:', err);
        showAlert('formAlert', 'خطای ارتباط با سرور', 'error');
        btn.disabled = false;
        btn.classList.remove('is-loading');
        if (span) span.textContent = 'ورود به حساب';
      });
    });

    upd();
  }

  /* ═══════ SIGNUP ═══════ */
  function initSignup() {
    var form = document.getElementById('signupForm');
    if (!form) return;

    console.log('✅ initSignup: form found');

    var name  = document.getElementById('signup-name');
    var phone = document.getElementById('signup-phone');
    var email = document.getElementById('signup-email');
    var pass  = document.getElementById('signup-password');
    var passC = document.getElementById('signup-password-confirm');
    var cap   = document.getElementById('signup-captcha');
    var terms = document.getElementById('signup-terms');
    var btn   = document.getElementById('signupBtn');
    if (!phone || !pass || !passC || !cap || !terms || !btn) {
      console.error('❌ Signup fields missing');
      return;
    }

    function valid() {
      if (!isValidPhone(phone.value)) return false;
      if (email && email.value.trim() && !isValidEmail(email.value.trim())) return false;
      if (!isValidPassword(pass.value)) return false;
      if (pass.value !== passC.value) return false;
      if (cap.value.length !== 5) return false;
      if (!terms.checked) return false;
      return true;
    }

    function upd() { btn.disabled = !valid(); }

    phone.addEventListener('input', function (e) {
      e.target.value = toEnglish(e.target.value).replace(/\D/g, '').slice(0, 11);
      clearErr('signup-phone');
      upd();
    });
    email && email.addEventListener('input', function () {
      var v = email.value.trim();
      if (v && !isValidEmail(v)) showErr('signup-email', 'ایمیل معتبر نیست');
      else clearErr('signup-email');
      upd();
    });
    pass.addEventListener('input', function () {
      var v = pass.value;
      if (v && !isValidPassword(v)) {
        showErr('signup-password', v.length < 8 ? 'رمز باید حداقل ۸ کاراکتر باشد' : 'رمز باید شامل حرف و عدد باشد');
      } else clearErr('signup-password');
      if (passC.value) {
        if (passC.value !== v) showErr('signup-password-confirm', 'رمزها یکسان نیستند');
        else clearErr('signup-password-confirm');
      }
      upd();
    });
    passC.addEventListener('input', function () {
      if (passC.value && passC.value !== pass.value) {
        showErr('signup-password-confirm', 'رمزها یکسان نیستند');
      } else clearErr('signup-password-confirm');
      upd();
    });
    cap.addEventListener('input', function (e) {
      e.target.value = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 5);
      clearErr('signup-captcha');
      upd();
    });
    terms.addEventListener('change', function () {
      clearErr('signup-terms');
      upd();
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      console.log('🔵 SIGNUP SUBMIT');
      clearAlert('signupAlert');

      if (!isValidPhone(phone.value)) { showErr('signup-phone', 'شماره موبایل معتبر نیست'); return; }
      if (!isValidPassword(pass.value)) { showErr('signup-password', 'رمز عبور معتبر نیست'); return; }
      if (pass.value !== passC.value) { showErr('signup-password-confirm', 'رمزها یکسان نیستند'); return; }
      if (cap.value.length !== 5) { showErr('signup-captcha', 'کد امنیتی را کامل وارد کنید'); return; }
      if (!terms.checked) { showErr('signup-terms', 'پذیرش قوانین الزامی است'); return; }

      btn.disabled = true;
      btn.classList.add('is-loading');
      var span = btn.querySelector('span');
      if (span) span.textContent = 'در حال ارسال...';

      var fd = new FormData(form);
      fd.set('phone', normalizePhone(phone.value));

      fetch('/api/signup-process.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': getCsrf() },
        body: fd
      })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        console.log('📥 SIGNUP response:', data);
        if (data && data.status === 'success') {
          showAlert('signupAlert', 'کد تأیید ارسال شد. در حال انتقال...', 'success');
          setTimeout(function () {
            window.location.href = data.redirect ||
              ('/auth/verify.php?phone=' + encodeURIComponent(normalizePhone(phone.value)) + '&purpose=signup');
          }, 900);
        } else {
          var msg = (data && data.message) || 'خطا در ثبت‌نام';
          if (data && data.field && data.field !== 'general') showErr('signup-' + data.field, msg);
          else showAlert('signupAlert', msg, 'error');

          refreshCaptcha('signupCaptchaImage');
          cap.value = '';
          btn.disabled = false;
          btn.classList.remove('is-loading');
          if (span) span.textContent = 'ساخت حساب کاربری';
          upd();
        }
      })
      .catch(function (err) {
        console.error('❌ SIGNUP fetch error:', err);
        showAlert('signupAlert', 'خطای ارتباط با سرور', 'error');
        btn.disabled = false;
        btn.classList.remove('is-loading');
        if (span) span.textContent = 'ساخت حساب کاربری';
      });
    });

    upd();
  }

  /* ═══════ VERIFY ═══════ */
  function initVerify() {
    var otpInputs = document.querySelectorAll('.otp-input');
    if (!otpInputs.length) return;

    var phone   = document.getElementById('verifyPhone');
    var purpose = document.getElementById('verifyPurpose');
    var btn     = document.getElementById('verifyBtn');
    var resend  = document.getElementById('resendBtn');
    var timerEl = document.getElementById('timer');
    var timerTx = document.getElementById('timerText');
    var form    = document.getElementById('verifyForm');
    if (!form || !btn) return;

    console.log('✅ initVerify');

    function getCode() {
      return Array.from(otpInputs).map(function (i) { return i.value; }).join('');
    }

    function upd() { btn.disabled = getCode().length !== 6; }

    otpInputs.forEach(function (input, idx) {
      input.addEventListener('input', function (e) {
        e.target.value = e.target.value.replace(/\D/g, '').slice(0, 1);
        if (e.target.value && idx < otpInputs.length - 1) otpInputs[idx + 1].focus();
        if (e.target.value) input.classList.add('filled');
        else input.classList.remove('filled');
        upd();
        if (getCode().length === 6) setTimeout(function () { form.requestSubmit(); }, 120);
      });

      input.addEventListener('keydown', function (e) {
        if (e.key === 'Backspace' && !e.target.value && idx > 0) otpInputs[idx - 1].focus();
        if (e.key === 'ArrowLeft' && idx < otpInputs.length - 1) { e.preventDefault(); otpInputs[idx + 1].focus(); }
        if (e.key === 'ArrowRight' && idx > 0) { e.preventDefault(); otpInputs[idx - 1].focus(); }
      });

      input.addEventListener('paste', function (e) {
        e.preventDefault();
        var data = (e.clipboardData || window.clipboardData).getData('text');
        var digits = data.replace(/\D/g, '').slice(0, 6).split('');
        digits.forEach(function (d, i) {
          if (otpInputs[i]) {
            otpInputs[i].value = d;
            otpInputs[i].classList.add('filled');
          }
        });
        upd();
        if (getCode().length === 6) setTimeout(function () { form.requestSubmit(); }, 120);
      });
    });

    var timeLeft = 120, timerInt = null;
    function startTimer() {
      if (timerInt) clearInterval(timerInt);
      timeLeft = 120;
      if (resend) resend.disabled = true;
      if (timerTx) timerTx.style.display = 'inline';
      if (timerEl) timerEl.textContent = timeLeft;
      timerInt = setInterval(function () {
        timeLeft--;
        if (timerEl) timerEl.textContent = timeLeft;
        if (timeLeft <= 0) {
          clearInterval(timerInt);
          if (timerTx) timerTx.style.display = 'none';
          if (resend) resend.disabled = false;
        }
      }, 1000);
    }
    if (timerEl) startTimer();

    if (resend) {
      resend.addEventListener('click', function () {
        resend.disabled = true;
        clearAlert('formAlert');

        fetch('/api/send-otp.php', {
          method: 'POST',
          credentials: 'same-origin',
          headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token': getCsrf()
          },
          body: JSON.stringify({
            phone: phone ? phone.value : '',
            purpose: purpose ? purpose.value : 'signup'
          })
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (data && data.status === 'success') {
            showAlert('formAlert', 'کد جدید ارسال شد', 'success');
            otpInputs.forEach(function (i) { i.value = ''; i.classList.remove('filled'); });
            if (otpInputs[0]) otpInputs[0].focus();
            upd();
            startTimer();
          } else {
            showAlert('formAlert', (data && data.message) || 'خطا در ارسال', 'error');
            resend.disabled = false;
          }
        })
        .catch(function () {
          showAlert('formAlert', 'خطای ارتباط با سرور', 'error');
          resend.disabled = false;
        });
      });
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      clearAlert('formAlert');

      var code = getCode();
      if (code.length !== 6) {
        showAlert('formAlert', 'کد ۶ رقمی را کامل وارد کنید', 'error');
        return;
      }

      btn.disabled = true;
      btn.classList.add('is-loading');
      var span = btn.querySelector('span');
      if (span) span.textContent = 'در حال بررسی...';

      fetch('/api/verify-otp.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
          'X-CSRF-Token': getCsrf()
        },
        body: JSON.stringify({
          phone: phone ? phone.value : '',
          code: code,
          purpose: purpose ? purpose.value : 'signup'
        })
      })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data && data.status === 'success') {
          showAlert('formAlert', 'تأیید موفق! در حال انتقال...', 'success');
          setTimeout(function () {
            window.location.href = data.redirect || '/auth/account.php';
          }, 700);
        } else {
          showAlert('formAlert', (data && data.message) || 'کد نادرست است', 'error');
          otpInputs.forEach(function (i) { i.value = ''; i.classList.remove('filled'); });
          if (otpInputs[0]) otpInputs[0].focus();
          upd();
          btn.classList.remove('is-loading');
          if (span) span.textContent = 'تأیید و ادامه';
        }
      })
      .catch(function () {
        showAlert('formAlert', 'خطای ارتباط با سرور', 'error');
        btn.classList.remove('is-loading');
        if (span) span.textContent = 'تأیید و ادامه';
      });
    });

    upd();
  }

  /* ═══════ FORGOT ═══════ */
  function initForgot() {
    var form = document.getElementById('forgotForm');
    if (!form) return;

    console.log('✅ initForgot');

    var phone = document.getElementById('phone');
    var cap   = document.getElementById('captcha');
    var btn   = document.getElementById('forgotBtn');
    if (!phone || !cap || !btn) return;

    function valid() { return isValidPhone(phone.value) && cap.value.length === 5; }
    function upd() { btn.disabled = !valid(); }

    phone.addEventListener('input', function (e) {
      e.target.value = toEnglish(e.target.value).replace(/\D/g, '').slice(0, 11);
      clearErr('phone');
      upd();
    });
    cap.addEventListener('input', function (e) {
      e.target.value = e.target.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 5);
      clearErr('captcha');
      upd();
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      clearAlert('formAlert');

      if (!isValidPhone(phone.value)) { showErr('phone', 'شماره موبایل معتبر نیست'); return; }
      if (cap.value.length !== 5) { showErr('captcha', 'کد امنیتی را کامل وارد کنید'); return; }

      btn.disabled = true;
      btn.classList.add('is-loading');
      var span = btn.querySelector('span');
      if (span) span.textContent = 'در حال ارسال...';

      var fd = new FormData(form);
      fd.set('phone', normalizePhone(phone.value));

      fetch('/api/forgot-process.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': getCsrf() },
        body: fd
      })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data && data.status === 'success') {
          showAlert('formAlert', 'کد بازیابی ارسال شد. در حال انتقال...', 'success');
          setTimeout(function () {
            window.location.href = data.redirect ||
              ('/auth/verify.php?phone=' + encodeURIComponent(normalizePhone(phone.value)) + '&purpose=forgot');
          }, 900);
        } else {
          var msg = (data && data.message) || 'خطا در ارسال';
          if (data && data.field && data.field !== 'general') showErr(data.field, msg);
          else showAlert('formAlert', msg, 'error');

          refreshCaptcha('captchaImage');
          cap.value = '';
          btn.disabled = false;
          btn.classList.remove('is-loading');
          if (span) span.textContent = 'ارسال کد بازیابی';
          upd();
        }
      })
      .catch(function () {
        showAlert('formAlert', 'خطای ارتباط با سرور', 'error');
        btn.disabled = false;
        btn.classList.remove('is-loading');
        if (span) span.textContent = 'ارسال کد بازیابی';
      });
    });

    upd();
  }

  /* ═══════ RESET ═══════ */
  function initReset() {
    var form = document.getElementById('resetForm');
    if (!form) return;

    console.log('✅ initReset');

    var pass  = document.getElementById('password');
    var passC = document.getElementById('password_confirm');
    var btn   = document.getElementById('resetBtn');
    if (!pass || !passC || !btn) return;

    function valid() { return isValidPassword(pass.value) && pass.value === passC.value; }
    function upd() { btn.disabled = !valid(); }

    pass.addEventListener('input', function () {
      var v = pass.value;
      if (v && !isValidPassword(v)) {
        showErr('password', v.length < 8 ? 'رمز باید حداقل ۸ کاراکتر باشد' : 'رمز باید شامل حرف و عدد باشد');
      } else clearErr('password');
      if (passC.value && passC.value !== v) showErr('password_confirm', 'رمزها یکسان نیستند');
      else clearErr('password_confirm');
      upd();
    });
    passC.addEventListener('input', function () {
      if (passC.value && passC.value !== pass.value) {
        showErr('password_confirm', 'رمزها یکسان نیستند');
      } else clearErr('password_confirm');
      upd();
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      clearAlert('formAlert');

      if (!isValidPassword(pass.value)) { showErr('password', 'رمز عبور معتبر نیست'); return; }
      if (pass.value !== passC.value) { showErr('password_confirm', 'رمزها یکسان نیستند'); return; }

      btn.disabled = true;
      btn.classList.add('is-loading');
      var span = btn.querySelector('span');
      if (span) span.textContent = 'در حال ذخیره...';

      var fd = new FormData(form);

      fetch('/api/reset-process.php', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': getCsrf() },
        body: fd
      })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        if (data && data.status === 'success') {
          showAlert('formAlert', 'رمز عبور با موفقیت تغییر کرد. در حال انتقال...', 'success');
          setTimeout(function () {
            window.location.href = data.redirect || '/auth/login.php';
          }, 1000);
        } else {
          var msg = (data && data.message) || 'خطا در ذخیره';
          if (data && data.field && data.field !== 'general') showErr(data.field, msg);
          else showAlert('formAlert', msg, 'error');

          btn.disabled = false;
          btn.classList.remove('is-loading');
          if (span) span.textContent = 'ذخیره رمز جدید';
          upd();
        }
      })
      .catch(function () {
        showAlert('formAlert', 'خطای ارتباط با سرور', 'error');
        btn.disabled = false;
        btn.classList.remove('is-loading');
        if (span) span.textContent = 'ذخیره رمز جدید';
      });
    });

    upd();
  }

  /* ═══════ INIT — اجرای فوری اگه DOM آماده‌ست ═══════ */
  function init() {
    console.log('🔧 Running auth init...');
    initPasswordToggles();
    initCaptchaClick();
    initLogin();
    initSignup();
    initVerify();
    initForgot();
    initReset();
    console.log('✅ Auth init done');
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    // DOM آماده‌ست، فوری اجرا کن
    init();
  }
})();