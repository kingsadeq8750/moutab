<?php
/**
 * auth/login.php — ورود
 * مسیر: public_html/auth/login.php
 */
require_once __DIR__ . '/../config/init.php';

auth_redirect_if_logged();

if (!empty($_GET['redirect'])) {
    $_SESSION['redirect_after_login'] = $_GET['redirect'];
}

$pageTitle = 'ورود | آرایشی';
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
            <h1>ورود به حساب</h1>
            <p>خوش برگشتی! لطفاً وارد شو</p>
        </div>

        <form id="loginForm" class="auth-form" autocomplete="off">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="login-input">موبایل یا ایمیل <span class="required">*</span></label>
                <input type="text" id="login-input" name="login"
                       placeholder="09123456789 یا example@gmail.com"
                       autocomplete="username" required autofocus>
                <div class="form-error" id="login-input-error"></div>
            </div>

            <div class="form-group">
                <label for="password">رمز عبور <span class="required">*</span></label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password"
                           placeholder="رمز عبور" autocomplete="current-password" required>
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
                <div class="form-error" id="password-error"></div>
            </div>

            <div class="form-group">
                <label for="captcha">کد امنیتی <span class="required">*</span></label>
                <div class="captcha-wrapper">
                    <input type="text" id="captcha" name="captcha"
                           placeholder="کد را وارد کنید"
                           maxlength="5" autocomplete="off" dir="ltr" required>
                    <img id="captchaImage"
                         src="/auth/captcha.php?t=<?= time() ?>"
                         alt="کد امنیتی"
                         class="captcha-img"
                         title="کلیک برای تغییر">
                </div>
                <div class="form-error" id="captcha-error"></div>
            </div>

            <div class="row-group">
                <label class="checkbox-label">
                    <input type="checkbox" name="remember" value="1">
                    <span>مرا به خاطر بسپار</span>
                </label>
                <a href="/auth/forgot-password.php" class="forgot-link">فراموشی رمز؟</a>
            </div>

            <div class="form-alert" id="formAlert"></div>

            <button type="submit" id="loginBtn" class="auth-btn" disabled>
                <span>ورود به حساب</span>
            </button>
        </form>

        <div class="auth-footer">
            <p>حساب کاربری نداری؟ <a href="/auth/signup.php">ثبت‌نام کن</a></p>
        </div>

    </div>
</div>
</main>

<?php include __DIR__ . '/../components/footer.php'; ?>

<script>
window.AUTH_PAGE = {
    csrf: '<?= csrf_token() ?>',
    mode: 'login'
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