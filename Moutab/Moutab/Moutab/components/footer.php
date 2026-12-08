<?php
/**
 * components/footer.php
 * فوتر سراسری — روی همه صفحات
 * شامل: برندها + درباره + لینک‌ها + تماس + شبکه‌های اجتماعی + کپی‌رایت
 */

if (!function_exists('e')) {
    $__init = __DIR__ . '/../config/init.php';
    if (file_exists($__init)) require_once $__init;
}

/* ────── برندهایی که با ما کار کرده‌اند ────── */
$partnerBrands = [];
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $stmt = $pdo->query("
            SELECT name, logo
            FROM brands
            WHERE status = 1
            ORDER BY sort_order ASC, id ASC
            LIMIT 15
        ");
        $partnerBrands = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) { $partnerBrands = []; }
}

/** تابع عکس */
if (!function_exists('footer_img')) {
    function footer_img($rel) {
        $rel = trim((string)$rel);
        if ($rel === '') return '';
        $p = __DIR__ . '/../' . ltrim($rel, '/');
        return file_exists($p) ? '/' . ltrim($rel, '/') : '';
    }
}

/** سال جاری */
$year = date('Y');
?>
<footer class="site-footer" role="contentinfo">

    <!-- ═══════════ نوار برندها ═══════════ -->
    <?php if (!empty($partnerBrands)): ?>
    <div class="footer-brands-strip">
        <div class="footer-inner">
            <div class="footer-brands-swiper">
                <div class="swiper-wrapper">
                    <?php foreach ($partnerBrands as $b):
                        $logo = footer_img($b['logo'] ?? '');
                    ?>
                    <div class="swiper-slide footer-brand-item">
                        <?php if ($logo): ?>
                            <img src="<?= e($logo) ?>" alt="<?= e($b['name']) ?>" loading="lazy">
                        <?php else: ?>
                            <span class="footer-brand-text"><?= e($b['name']) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- ═══════════ بخش اصلی ═══════════ -->
    <div class="footer-main">
        <div class="footer-inner">
            <div class="footer-grid">

                <!-- ─────── ستون ۱: برند ─────── -->
                <div class="footer-col footer-about">
                    <a href="/index.php" class="footer-logo">
                        <span class="footer-logo-name">آرایشی</span>
                        <span class="footer-logo-sub">BEAUTY STORE</span>
                    </a>
                    <p class="footer-desc">
                        فروشگاه تخصصی محصولات آرایشی، مراقبت پوست و مو و بهداشت شخصی.
                        با ضمانت اصالت کالا، ارسال سریع و پشتیبانی حرفه‌ای.
                    </p>

                    <div class="footer-social">
                        <a href="#" aria-label="اینستاگرام" class="social-link">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="3" y="3" width="18" height="18" rx="5"/>
                                <circle cx="12" cy="12" r="4"/>
                                <circle cx="17.5" cy="6.5" r="1"/>
                            </svg>
                        </a>
                        <a href="#" aria-label="تلگرام" class="social-link">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="m21 3-18 7 7 2 2 7 9-16Z"/>
                                <path d="m10 12 5-4"/>
                            </svg>
                        </a>
                        <a href="#" aria-label="واتساپ" class="social-link">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M20 11.5a8 8 0 0 1-11.8 7L4 20l1.5-4A8 8 0 1 1 20 11.5Z"/>
                                <path d="M8.5 8.5c.3 2 2 4 4 5"/>
                            </svg>
                        </a>
                        <a href="#" aria-label="یوتیوب" class="social-link">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="3" y="6" width="18" height="12" rx="4"/>
                                <path d="m10 9 5 3-5 3Z"/>
                            </svg>
                        </a>
                    </div>
                </div>

                <!-- ─────── ستون ۲: دسترسی سریع ─────── -->
                <div class="footer-col">
                    <h3 class="footer-title">دسترسی سریع</h3>
                    <ul class="footer-links">
                        <li><a href="/index.php">صفحه اصلی</a></li>
                        <li><a href="/products.php">همه محصولات</a></li>
                        <li><a href="/hair-types.php">انواع مو</a></li>
                        <li><a href="/brands.php">برندها</a></li>
                        <li><a href="/blog.php">وبلاگ</a></li>
                        <li><a href="/contact.php">تماس با ما</a></li>
                    </ul>
                </div>

                <!-- ─────── ستون ۳: خدمات مشتریان ─────── -->
                <div class="footer-col">
                    <h3 class="footer-title">خدمات مشتریان</h3>
                    <ul class="footer-links">
                        <li><a href="/about.php">درباره ما</a></li>
                        <li><a href="/faq.php">سوالات متداول</a></li>
                        <li><a href="/terms.php">قوانین و مقررات</a></li>
                        <li><a href="/privacy.php">حریم خصوصی</a></li>
                        <li><a href="/track-order.php">پیگیری سفارش</a></li>
                        <li><a href="/return-policy.php">رویه بازگشت</a></li>
                    </ul>
                </div>

                <!-- ─────── ستون ۴: تماس ─────── -->
                <div class="footer-col footer-contact">
                    <h3 class="footer-title">تماس با ما</h3>

                    <div class="footer-contact-item">
                        <span class="footer-contact-icon">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3 19.5 19.5 0 0 1-6-6 19.8 19.8 0 0 1-3-8.7A2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.3 1.8.6 2.6a2 2 0 0 1-.4 2.1L8 9.7a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.8.3 1.7.5 2.6.6a2 2 0 0 1 1.7 2Z"/>
                            </svg>
                        </span>
                        <div>
                            <div class="footer-contact-label">تماس</div>
                            <a href="tel:+982100000000" class="footer-contact-value" dir="ltr">+98 21 0000 0000</a>
                        </div>
                    </div>

                    <div class="footer-contact-item">
                        <span class="footer-contact-icon">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="3" y="5" width="18" height="14" rx="2"/>
                                <path d="m3 7 9 6 9-6"/>
                            </svg>
                        </span>
                        <div>
                            <div class="footer-contact-label">ایمیل</div>
                            <a href="mailto:info@moutab.ir" class="footer-contact-value" dir="ltr">info@moutab.ir</a>
                        </div>
                    </div>

                    <div class="footer-contact-item">
                        <span class="footer-contact-icon">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <circle cx="12" cy="10" r="3"/>
                                <path d="M12 2a8 8 0 0 0-8 8c0 5.4 8 12 8 12s8-6.6 8-12a8 8 0 0 0-8-8Z"/>
                            </svg>
                        </span>
                        <div>
                            <div class="footer-contact-label">آدرس</div>
                            <span class="footer-contact-value">تهران، خیابان ...</span>
                        </div>
                    </div>

                    <div class="footer-hours">
                        <span>پاسخگویی: شنبه تا پنج‌شنبه، ۹ تا ۱۸</span>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- ═══════════ نمادها + کپی‌رایت ═══════════ -->
    <div class="footer-bottom">
        <div class="footer-inner">

            <div class="footer-badges">
                <a href="#" class="footer-badge" title="نماد اعتماد الکترونیکی">
                    <span class="badge-icon">🛡</span>
                    <span class="badge-text">
                        <strong>نماد اعتماد</strong>
                        <small>الکترونیکی</small>
                    </span>
                </a>
                <a href="#" class="footer-badge" title="ساماندهی">
                    <span class="badge-icon">✓</span>
                    <span class="badge-text">
                        <strong>ساماندهی</strong>
                        <small>رسانه‌های دیجیتال</small>
                    </span>
                </a>
            </div>

            <div class="footer-copy">
                © <?= e($year) ?> <strong>NetAra</strong> — تمامی حقوق محفوظ است.
            </div>

        </div>
    </div>

</footer>