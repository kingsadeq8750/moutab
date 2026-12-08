<?php
/**
 * auth/signup.php — ثبت‌نام
 * مسیر: public_html/auth/signup.php
 */
require_once __DIR__ . '/../config/init.php';

auth_redirect_if_logged();

if (!empty($_GET['redirect'])) {
    $_SESSION['redirect_after_login'] = $_GET['redirect'];
}

$pageTitle = 'ثبت‌نام | آرایشی';
?>
<!doctype html>
<html lang="fa" dir="rtl" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#b32a65">
<meta name="color-scheme" content="light dark">
<meta name="csrf-token" content="<?= csrf_token() ?>">
<title><?= e($pageTitle) ?></title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" type="image/svg+xml" href="/assets/svg/favicon.svg">

<?php
$cssFiles = ['base', 'header', 'auth', 'footer', 'responsive'];
foreach ($cssFiles as $file) {
    $p = __DIR__ . '/../assets/css/' . $file . '.css';
    if (file_exists($p)) {
        echo '<link rel="stylesheet" href="/assets/css/' . $file . '.css?v=' . filemtime($p) . '">' . PHP_EOL;
    }
}
?>
</head>
<body>

<a href="#main" class="skip-link">رفتن به محتوای اصلی</a>

<?php include __DIR__ . '/../components/header.php'; ?>

<main id="main">
<div class="auth-page">
    <div class="auth-container">

        <div class="auth-header">
            <a href="/index.php" class="auth-logo">
                <span class="auth-logo-name">آرایشی</span>
                <span class="auth-logo-sub">BEAUTY STORE</span>
            </a>
            <h1>ساخت حساب کاربری</h1>
            <p>در چند ثانیه ثبت‌نام کن</p>
        </div>

        <form id="signupForm" class="auth-form" autocomplete="off">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="signup-name">نام و نام خانوادگی <span class="optional">(اختیاری)</span></label>
                <input type="text" id="signup-name" name="name"
                       placeholder="مثلاً: سارا احمدی" autocomplete="name">
                <div class="form-error" id="signup-name-error"></div>
            </div>

            <div class="form-group">
                <label for="signup-phone">شماره موبایل <span class="required">*</span></label>
                <input type="tel" id="signup-phone" name="phone"
                       placeholder="09123456789"
                       inputmode="numeric" maxlength="11" dir="ltr"
                       autocomplete="tel" required autofocus>
                <div class="form-error" id="signup-phone-error"></div>
            </div>

            <div class="form-group">
                <label for="signup-email">ایمیل <span class="optional">(اختیاری)</span></label>
                <input type="email" id="signup-email" name="email"
                       placeholder="example@gmail.com" dir="ltr" autocomplete="email">
                <div class="form-error" id="signup-email-error"></div>
            </div>

            <div class="form-group">
                <label for="signup-password">رمز عبور <span class="required">*</span></label>
                <div class="password-wrapper">
                    <input type="password" id="signup-password" name="password"
                           placeholder="حداقل ۸ کاراکتر، حرف و عدد"
                           autocomplete="new-password" required>
                    <button type="button" class="toggle-password" aria-label="نمایش رمز">
                        <svg class="eye-show" viewBox="0 0 24 24">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg class="eye-hide" viewBox="0 0 24 24">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                            <circle cx="12" cy="12" r="3"/>
                            <path d="m3 3 18 18"/>
                        </svg>
                    </button>
                </div>
                <div class="form-error" id="signup-password-error"></div>
            </div>

            <div class="form-group">
                <label for="signup-password-confirm">تکرار رمز عبور <span class="required">*</span></label>
                <div class="password-wrapper">
                    <input type="password" id="signup-password-confirm" name="password_confirm"
                           placeholder="رمز را دوباره وارد کن"
                           autocomplete="new-password" required>
                    <button type="button" class="toggle-password" aria-label="نمایش رمز">
                        <svg class="eye-show" viewBox="0 0 24 24">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg class="eye-hide" viewBox="0 0 24 24">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                            <circle cx="12" cy="12" r="3"/>
                            <path d="m3 3 18 18"/>
                        </svg>
                    </button>
                </div>
                <div class="form-error" id="signup-password-confirm-error"></div>
            </div>

            <div class="form-group">
                <label for="signup-captcha">کد امنیتی <span class="required">*</span></label>
                <div class="captcha-wrapper">
                    <input type="text" id="signup-captcha" name="captcha"
                           placeholder="کد را وارد کنید"
                           maxlength="5" autocomplete="off" dir="ltr" required>
                    <img id="signupCaptchaImage"
                         src="/auth/captcha.php?t=<?= time() + 1 ?>"
                         alt="کد امنیتی"
                         class="captcha-img"
                         title="کلیک برای تغییر">
                </div>
                <div class="form-error" id="signup-captcha-error"></div>
            </div>

            <div class="form-group checkbox-group">
                <label class="checkbox-label">
                    <input type="checkbox" id="signup-terms" name="terms" value="1" required>
                    <span><a href="/terms.php" target="_blank">قوانین و مقررات</a> را می‌پذیرم</span>
                </label>
                <div class="form-error" id="signup-terms-error"></div>
            </div>

            <div class="form-alert" id="signupAlert"></div>

            <button type="submit" id="signupBtn" class="auth-btn" disabled>
                <span>ساخت حساب کاربری</span>
            </button>
        </form>

        <div class="auth-footer">
            <p>قبلاً ثبت‌نام کردی؟ <a href="/auth/login.php">وارد شو</a></p>
        </div>

    </div>
</div>
</main>

<?php include __DIR__ . '/../components/footer.php'; ?>

<script>
window.AUTH_PAGE = {
    csrf: '<?= csrf_token() ?>',
    mode: 'signup'
};
</script>

<?php
$jsFiles = ['theme', 'menu', 'auth'];
foreach ($jsFiles as $file) {
    $p = __DIR__ . '/../assets/js/' . $file . '.js';
    if (file_exists($p)) {
        echo '<script src="/assets/js/' . $file . '.js?v=' . filemtime($p) . '" defer></script>' . PHP_EOL;
    }
}
?>
</body>
</html>