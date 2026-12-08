
/* =====================================================
   COMMON.JS - توابع مشترک احراز هویت
   آرایشی
===================================================== */

'use strict';

// =====================================================
// CSRF TOKEN
// =====================================================
function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
}

// =====================================================
// تبدیل اعداد فارسی/عربی به انگلیسی
// =====================================================
function toEnglishDigits(str) {
    if (!str) return '';
    const persian = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
    const arabic  = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
    let result = String(str);
    for (let i = 0; i < 10; i++) {
        result = result.split(persian[i]).join(i);
        result = result.split(arabic[i]).join(i);
    }
    return result;
}

// =====================================================
// نرمال‌سازی شماره موبایل
// =====================================================
function normalizePhone(phone) {
    let value = toEnglishDigits(phone).replace(/\D/g, '');
    
    if (value.startsWith('0098')) value = value.substring(4);
    else if (value.startsWith('+98')) value = value.substring(3);
    else if (value.startsWith('98') && value.length === 12) value = value.substring(2);
    
    if (value.startsWith('9') && value.length === 10) value = '0' + value;
    
    return value;
}

// =====================================================
// اعتبارسنجی شماره موبایل ایران
// =====================================================
function isValidPhone(phone) {
    const value = normalizePhone(phone);
    return /^09\d{9}$/.test(value);
}

// =====================================================
// اعتبارسنجی ایمیل
// =====================================================
function isValidEmail(email) {
    if (!email) return false;
    const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return regex.test(email);
}

// =====================================================
// اعتبارسنجی رمز عبور (حداقل ۸ کاراکتر، حرف + عدد)
// =====================================================
function isValidPassword(password) {
    if (!password || password.length < 8) return false;
    const hasLetter = /[a-zA-Z]/.test(password);
    const hasNumber = /\d/.test(password);
    return hasLetter && hasNumber;
}

// =====================================================
// نمایش خطا زیر فیلد
// =====================================================
function showFieldError(fieldId, message) {
    const field = document.getElementById(fieldId);
    const errorBox = document.getElementById(fieldId + '-error');
    
    if (field) field.classList.add('error');
    if (errorBox) {
        errorBox.textContent = message;
        errorBox.style.display = 'block';
    }
}

// =====================================================
// پاک کردن خطای فیلد
// =====================================================
function clearFieldError(fieldId) {
    const field = document.getElementById(fieldId);
    const errorBox = document.getElementById(fieldId + '-error');
    
    if (field) field.classList.remove('error');
    if (errorBox) {
        errorBox.textContent = '';
        errorBox.style.display = 'none';
    }
}

// =====================================================
// نمایش پیام کلی فرم (بالای دکمه)
// =====================================================
function showFormAlert(message, type = 'error') {
    const alertBox = document.getElementById('formAlert');
    if (!alertBox) return;
    
    alertBox.textContent = message;
    alertBox.className = 'form-alert ' + type;
    alertBox.style.display = 'block';
    
    // اسکرول به پیام
    alertBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

function clearFormAlert() {
    const alertBox = document.getElementById('formAlert');
    if (!alertBox) return;
    alertBox.textContent = '';
    alertBox.style.display = 'none';
}

// =====================================================
// فعال/غیرفعال کردن دکمه
// =====================================================
function setButtonLoading(button, loading) {
    if (!button) return;
    
    if (loading) {
        button.disabled = true;
        button.classList.add('loading');
        button.dataset.originalText = button.textContent;
        button.textContent = '';
    } else {
        button.disabled = false;
        button.classList.remove('loading');
        if (button.dataset.originalText) {
            button.textContent = button.dataset.originalText;
        }
    }
}

// =====================================================
// تغییر تصویر کپچا
// =====================================================
function refreshCaptcha() {
    const img = document.getElementById('captchaImage');
    if (img) {
        img.src = '/auth/captcha.php?t=' + Date.now();
    }
    const input = document.getElementById('captcha');
    if (input) {
        input.value = '';
        clearFieldError('captcha');
    }
}

// =====================================================
// نمایش/مخفی کردن رمز
// =====================================================
function initPasswordToggles() {
    document.querySelectorAll('.toggle-password').forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const wrapper = this.closest('.password-wrapper');
            if (!wrapper) return;
            const input = wrapper.querySelector('input');
            if (!input) return;
            
            if (input.type === 'password') {
                input.type = 'text';
                this.classList.add('visible');
                this.textContent = '🙈';
            } else {
                input.type = 'password';
                this.classList.remove('visible');
                this.textContent = '👁';
            }
        });
    });
}

// =====================================================
// ارسال درخواست AJAX
// =====================================================
async function postJSON(url, data) {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': getCsrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        body: JSON.stringify(data),
    });
    
    let json;
    try {
        json = await response.json();
    } catch (e) {
        throw new Error('پاسخ نامعتبر از سرور');
    }
    
    return { ok: response.ok, status: response.status, data: json };
}

async function postForm(url, formData) {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            'X-CSRF-Token': getCsrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
        body: formData,
    });
    
    let json;
    try {
        json = await response.json();
    } catch (e) {
        throw new Error('پاسخ نامعتبر از سرور');
    }
    
    return { ok: response.ok, status: response.status, data: json };
}

// =====================================================
// Debounce (برای اعتبارسنجی لحظه‌ای)
// =====================================================
function debounce(fn, delay = 300) {
    let timer = null;
    return function (...args) {
        clearTimeout(timer);
        timer = setTimeout(() => fn.apply(this, args), delay);
    };
}

// =====================================================
// راه‌اندازی اولیه
// =====================================================
document.addEventListener('DOMContentLoaded', () => {
    initPasswordToggles();
    
    // راه‌اندازی کلیک روی کپچا (اگر با تگ <img> ساده باشد)
    const captchaImg = document.getElementById('captchaImage');
    if (captchaImg && captchaImg.parentElement.tagName !== 'A') {
        captchaImg.addEventListener('click', refreshCaptcha);
        captchaImg.style.cursor = 'pointer';
    }
});
// =====================================================
// نمایش/مخفی کردن رمز عبور (نسخه global)
// =====================================================
function togglePasswordVisibility(btn) {
    if (!btn) return;
    
    var wrapper = btn.closest('.password-wrapper');
    if (!wrapper) return;
    
    var input = wrapper.querySelector('input');
    if (!input) return;
    
    if (input.type === 'password') {
        input.type = 'text';
        btn.textContent = 'مخفی';
        btn.classList.add('visible');
        btn.setAttribute('aria-label', 'مخفی کردن رمز');
    } else {
        input.type = 'password';
        btn.textContent = 'نمایش';
        btn.classList.remove('visible');
        btn.setAttribute('aria-label', 'نمایش رمز');
    }
}

// صادرات به window
window.togglePasswordVisibility = togglePasswordVisibility;
// صادرات جهانی
window.AuthCommon = {
    getCsrfToken,
    toEnglishDigits,
    normalizePhone,
    isValidPhone,
    isValidEmail,
    isValidPassword,
    showFieldError,
    clearFieldError,
    showFormAlert,
    clearFormAlert,
    setButtonLoading,
    refreshCaptcha,
    postJSON,
    postForm,
    debounce,
};
