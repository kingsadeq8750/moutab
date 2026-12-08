<?php
/**
 * auth/forgot-password.php — فراموشی رمز
 * مسیر: public_html/auth/forgot-password.php
 */
require_once __DIR__ . '/../config/init.php';

auth_redirect_if_logged();

$pageTitle = 'فراموشی رمز عبور | آرایشی';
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
            <h1>بازیابی رمز عبور</h1>
            <p>شماره موبایلی که با آن ثبت‌نام کرده‌اید را وارد کنید</p>
        </div>

        <form id="forgotForm" class="auth-form" autocomplete="off">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="phone">شماره موبایل <span class="required">*</span></label>
                <input type="tel" id="phone" name="phone"
                       placeholder="09123456789"
                       inputmode="numeric" maxlength="11" dir="ltr"
                       autocomplete="tel" required autofocus>
                <div class="form-error" id="phone-error"></div>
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

            <div class="form-alert" id="formAlert"></div>

            <button type="submit" id="forgotBtn" class="auth-btn" disabled>
                <span>ارسال کد بازیابی</span>
            </button>
        </form>

        <div class="auth-footer">
            <p>رمزت یادت اومد؟ <a href="/auth/login.php">بازگشت به ورود</a></p>
        </div>

    </div>
</div>
</main>

<?php include __DIR__ . '/../components/footer.php'; ?>

<script>
window.AUTH_PAGE = {
    csrf: '<?= csrf_token() ?>',
    mode: 'forgot'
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