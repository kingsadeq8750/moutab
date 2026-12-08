<?php
/**
 * auth/reset-password.php — تعیین رمز جدید
 * مسیر: public_html/auth/reset-password.php
 */
require_once __DIR__ . '/../config/init.php';

/* ────── چک session ────── */
$phone      = $_SESSION['reset_password_phone'] ?? '';
$verifiedAt = $_SESSION['reset_password_verified_at'] ?? 0;

if (!$phone || !$verifiedAt || (time() - $verifiedAt) > 600) {
    unset($_SESSION['reset_password_phone'], $_SESSION['reset_password_verified_at']);
    header('Location: /auth/forgot-password.php');
    exit;
}

$pageTitle = 'تعیین رمز جدید | آرایشی';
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
            <h1>تعیین رمز عبور جدید</h1>
            <p>یک رمز عبور قوی انتخاب کنید</p>
            <p class="verify-phone-display"><?= e($phone) ?></p>
        </div>

        <form id="resetForm" class="auth-form" autocomplete="off">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="password">رمز عبور جدید <span class="required">*</span></label>
                <div class="password-wrapper">
                    <input type="password" id="password" name="password"
                           placeholder="حداقل ۸ کاراکتر، حرف و عدد"
                           autocomplete="new-password" required autofocus>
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
                <label for="password_confirm">تکرار رمز جدید <span class="required">*</span></label>
                <div class="password-wrapper">
                    <input type="password" id="password_confirm" name="password_confirm"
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
                <div class="form-error" id="password_confirm-error"></div>
            </div>

            <div class="form-alert" id="formAlert"></div>

            <button type="submit" id="resetBtn" class="auth-btn" disabled>
                <span>ذخیره رمز جدید</span>
            </button>
        </form>

        <div class="auth-footer">
            <p><a href="/auth/login.php">بازگشت به ورود</a></p>
        </div>

    </div>
</div>
</main>

<?php include __DIR__ . '/../components/footer.php'; ?>

<script>
window.AUTH_PAGE = {
    csrf: '<?= csrf_token() ?>',
    mode: 'reset'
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