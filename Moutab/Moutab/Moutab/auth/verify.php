<?php
/**
 * auth/verify.php — تأیید OTP
 * مسیر: public_html/auth/verify.php
 */
require_once __DIR__ . '/../config/init.php';

$phone   = normalize_phone($_GET['phone'] ?? '');
$purpose = $_GET['purpose'] ?? 'signup';

if (!validate_iranian_phone($phone)) {
    header('Location: /auth/login.php');
    exit;
}

/* ────── چک session بر اساس purpose ────── */
if ($purpose === 'signup') {
    if (empty($_SESSION['pending_signup']) || $_SESSION['pending_signup']['phone'] !== $phone) {
        header('Location: /auth/signup.php');
        exit;
    }
} elseif ($purpose === 'forgot') {
    if (empty($_SESSION['forgot_password_phone']) || $_SESSION['forgot_password_phone'] !== $phone) {
        header('Location: /auth/forgot-password.php');
        exit;
    }
} else {
    header('Location: /auth/login.php');
    exit;
}

/* ────── متن داینامیک ────── */
$titles = [
    'signup' => ['title' => 'تأیید ثبت‌نام', 'desc' => 'کد ۶ رقمی به شماره زیر ارسال شد'],
    'forgot' => ['title' => 'بازیابی رمز', 'desc' => 'کد بازیابی به شماره زیر ارسال شد'],
];
$text = $titles[$purpose] ?? $titles['signup'];

$pageTitle = $text['title'] . ' | آرایشی';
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
            <h1><?= e($text['title']) ?></h1>
        </div>

        <div class="verify-info">
            <p style="color:var(--au-muted);font-size:.88rem;margin:0">
                <?= e($text['desc']) ?>
            </p>
            <div class="verify-phone-display"><?= e($phone) ?></div>
        </div>

        <form id="verifyForm" class="auth-form" autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" id="verifyPhone" value="<?= e($phone) ?>">
            <input type="hidden" id="verifyPurpose" value="<?= e($purpose) ?>">

            <div class="otp-container">
                <input type="tel" class="otp-input" maxlength="1" inputmode="numeric" autocomplete="one-time-code" autofocus>
                <input type="tel" class="otp-input" maxlength="1" inputmode="numeric">
                <input type="tel" class="otp-input" maxlength="1" inputmode="numeric">
                <input type="tel" class="otp-input" maxlength="1" inputmode="numeric">
                <input type="tel" class="otp-input" maxlength="1" inputmode="numeric">
                <input type="tel" class="otp-input" maxlength="1" inputmode="numeric">
            </div>

            <div class="otp-timer">
                <span id="timerText">ارسال مجدد کد در <b id="timer">120</b> ثانیه</span>
                <button type="button" id="resendBtn" class="resend-btn" disabled>
                    ارسال مجدد کد
                </button>
            </div>

            <div class="form-alert" id="formAlert"></div>

            <button type="submit" id="verifyBtn" class="auth-btn" disabled>
                <span>
                    <?php if ($purpose === 'forgot'): ?>
                        تأیید و ادامه
                    <?php else: ?>
                        تأیید و تکمیل ثبت‌نام
                    <?php endif; ?>
                </span>
            </button>
        </form>

        <div class="auth-footer">
            <p>
                شماره اشتباه است؟
                <?php if ($purpose === 'forgot'): ?>
                    <a href="/auth/forgot-password.php">تغییر شماره</a>
                <?php else: ?>
                    <a href="/auth/signup.php">تغییر شماره</a>
                <?php endif; ?>
            </p>
        </div>

    </div>
</div>
</main>

<?php include __DIR__ . '/../components/footer.php'; ?>

<script>
window.AUTH_PAGE = {
    csrf: '<?= csrf_token() ?>',
    mode: 'verify'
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