<?php
/**
 * contact.php — تماس با ما
 */
require_once __DIR__ . '/config/init.php';

$pageTitle = 'تماس با ما | آرایشی';
$pageDesc  = 'راه‌های ارتباطی با فروشگاه آرایشی — تلفن، ایمیل، آدرس و فرم تماس';

$success = '';
$error   = '';

/* ─────── پردازش فرم ─────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'نشست منقضی شده. صفحه را رفرش کنید.';
    } else {
        $name    = trim($_POST['name'] ?? '');
        $email   = trim($_POST['email'] ?? '');
        $phone   = trim($_POST['phone'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if ($name === '')    $error = 'نام و نام خانوادگی الزامی است.';
        elseif ($message === '') $error = 'متن پیام الزامی است.';
        elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'ایمیل معتبر نیست.';
        else {
            try {
                $pdo->prepare("
                    INSERT INTO contact_messages (name, email, phone, subject, message, created_at)
                    VALUES (:n, :e, :p, :s, :m, NOW())
                ")->execute([
                    ':n' => $name, ':e' => $email ?: null, ':p' => $phone ?: null,
                    ':s' => $subject ?: null, ':m' => $message,
                ]);
                $success = 'پیام شما با موفقیت ارسال شد. به‌زودی با شما تماس می‌گیریم.';
            } catch (Exception $e) {
                $error = 'خطا در ارسال پیام. لطفاً از راه‌های دیگر با ما تماس بگیرید.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="fa" dir="rtl" data-theme="light">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#b32a65">
<meta name="color-scheme" content="light dark">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($pageDesc) ?>">
<meta name="robots" content="index, follow">
<link rel="canonical" href="https://moutab.ir/contact.php">
<link rel="icon" type="image/svg+xml" href="/assets/svg/favicon.svg">
<?php
$cssFiles = ['base', 'header', 'static-pages', 'footer', 'responsive'];
foreach ($cssFiles as $file) {
    $p = __DIR__ . '/assets/css/' . $file . '.css';
    if (file_exists($p)) echo '<link rel="stylesheet" href="/assets/css/' . $file . '.css?v=' . filemtime($p) . '">' . PHP_EOL;
}
?>
</head>
<body>
<a href="#main" class="skip-link">رفتن به محتوای اصلی</a>
<?php include __DIR__ . '/components/header.php'; ?>

<main id="main">

<section class="sp-hero">
    <div class="sp-hero-inner">
        <span class="sp-hero-tag">📞 در خدمت شما</span>
        <h1>تماس با ما</h1>
        <p>از هر راهی که راحت‌ترید با ما در ارتباط باشید — ما همیشه پاسخگو هستیم</p>
    </div>
</section>

<div class="sp-page">
    <div class="sp-inner">
        <nav class="sp-breadcrumb">
            <a href="/index.php">خانه</a>
            <span>/</span>
            <span class="current">تماس با ما</span>
        </nav>

        <div class="sp-contact-layout">

            <!-- اطلاعات تماس -->
            <div class="sp-contact-info">

                <div class="sp-info-card">
                    <div class="sp-info-icon">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3 19.5 19.5 0 0 1-6-6 19.8 19.8 0 0 1-3-8.7A2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.3 1.8.6 2.6a2 2 0 0 1-.4 2.1L8 9.7a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.8.3 1.7.5 2.6.6a2 2 0 0 1 1.7 2Z"/>
                        </svg>
                    </div>
                    <div class="sp-info-content">
                        <div class="sp-info-label">تماس تلفنی</div>
                        <a href="tel:+982100000000" class="sp-info-value" dir="ltr">+98 21 0000 0000</a>
                        <div class="sp-info-sub">شنبه تا پنج‌شنبه — ۹ صبح تا ۶ عصر</div>
                    </div>
                </div>

                <div class="sp-info-card">
                    <div class="sp-info-icon">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                            <path d="m3 7 9 6 9-6"/>
                        </svg>
                    </div>
                    <div class="sp-info-content">
                        <div class="sp-info-label">ایمیل</div>
                        <a href="mailto:info@moutab.ir" class="sp-info-value" dir="ltr">info@moutab.ir</a>
                        <div class="sp-info-sub">پاسخ در کمتر از ۲۴ ساعت کاری</div>
                    </div>
                </div>

                <div class="sp-info-card">
                    <div class="sp-info-icon">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="10" r="3"/>
                            <path d="M12 2a8 8 0 0 0-8 8c0 5.4 8 12 8 12s8-6.6 8-12a8 8 0 0 0-8-8Z"/>
                        </svg>
                    </div>
                    <div class="sp-info-content">
                        <div class="sp-info-label">آدرس دفتر</div>
                        <span class="sp-info-value">تهران، خیابان ولیعصر، پلاک ۱۲۳</span>
                        <div class="sp-info-sub">طبقه سوم، واحد ۵</div>
                    </div>
                </div>

                <div class="sp-info-card">
                    <div class="sp-info-icon">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 12a8 8 0 0 1-12.5 6.7L3 21l2.3-5.5A8 8 0 1 1 21 12Z"/>
                        </svg>
                    </div>
                    <div class="sp-info-content">
                        <div class="sp-info-label">پشتیبانی آنلاین</div>
                        <a href="#" class="sp-info-value">چت آنلاین</a>
                        <div class="sp-info-sub">پاسخ فوری در ساعات کاری</div>
                    </div>
                </div>

            </div>

            <!-- فرم تماس -->
            <div class="sp-form-card">
                <h2>ارسال پیام</h2>
                <p class="sub">فرم زیر را پر کنید، در اسرع وقت پاسخ می‌دهیم</p>

                <?php if ($success): ?>
                    <div class="sp-alert success is-visible">✓ <?= e($success) ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="sp-alert error is-visible">⚠ <?= e($error) ?></div>
                <?php endif; ?>

                <form method="post">
                    <?= csrf_field() ?>

                    <div class="sp-form-group">
                        <label for="name">نام و نام خانوادگی *</label>
                        <input type="text" id="name" name="name" required
                               value="<?= e($_POST['name'] ?? '') ?>">
                    </div>

                    <div class="sp-form-group">
                        <label for="phone">شماره تماس</label>
                        <input type="tel" id="phone" name="phone" dir="ltr"
                               placeholder="09123456789"
                               value="<?= e($_POST['phone'] ?? '') ?>">
                    </div>

                    <div class="sp-form-group">
                        <label for="email">ایمیل</label>
                        <input type="email" id="email" name="email" dir="ltr"
                               placeholder="example@gmail.com"
                               value="<?= e($_POST['email'] ?? '') ?>">
                    </div>

                    <div class="sp-form-group">
                        <label for="subject">موضوع</label>
                        <input type="text" id="subject" name="subject"
                               value="<?= e($_POST['subject'] ?? '') ?>">
                    </div>

                    <div class="sp-form-group">
                        <label for="message">متن پیام *</label>
                        <textarea id="message" name="message" rows="5" required><?= e($_POST['message'] ?? '') ?></textarea>
                    </div>

                    <button type="submit" class="sp-form-submit">ارسال پیام</button>
                </form>
            </div>

        </div>
    </div>
</div>

</main>

<?php include __DIR__ . '/components/footer.php'; ?>
<?php
$jsFiles = ['theme', 'menu'];
foreach ($jsFiles as $file) {
    $p = __DIR__ . '/assets/js/' . $file . '.js';
    if (file_exists($p)) echo '<script src="/assets/js/' . $file . '.js?v=' . filemtime($p) . '" defer></script>' . PHP_EOL;
}
?>
</body>
</html>