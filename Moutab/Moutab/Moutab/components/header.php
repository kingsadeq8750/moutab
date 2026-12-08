<?php
/**
 * components/header.php
 * هدر دو ردیفی — فروشگاه آرایش بهداشتی
 * RTL + SEO + Cart Badge + Mega Menu + Mobile Drawer
 */

if (!function_exists('e')) {
    $__init = __DIR__ . '/../config/init.php';
    if (file_exists($__init)) {
        require_once $__init;
    }
}

// صفحه فعلی
$currentPath = basename(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
$isHome      = in_array($currentPath, ['index.php', '', '/'], true);

// تعداد سبد
$cartCount = 0;
if (isset($pdo) && $pdo instanceof PDO && function_exists('getCartCount')) {
    try { $cartCount = (int) getCartCount($pdo); } catch (Exception $ex) {}
}

// وضعیت ورود
$isLoggedIn  = function_exists('auth_check') && auth_check();
$currentUser = ($isLoggedIn && function_exists('auth_user')) ? auth_user() : null;

// ═══════ دسته‌های مگا منو ═══════
$megaCategories = [];

if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $stmt = $pdo->query("
            SELECT title, slug
            FROM categories
            WHERE status = 1
            ORDER BY sort_order ASC, id ASC
            LIMIT 20
        ");
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $megaCategories[] = [
                'title' => $r['title'],
                'slug'  => $r['slug'],
                'icon'  => '🛍️',
            ];
        }
    } catch (Exception $ex) {
        $megaCategories = [];
    }
}

if (empty($megaCategories)) {
    $megaCategories = [
        ['title' => 'کراتین مو',             'slug' => 'keratin',         'icon' => '💎'],
        ['title' => 'مخصوص انواع مو',        'slug' => 'all-hair-types',  'icon' => '✨'],
        ['title' => 'مخصوص مو رنگ و دکلره',  'slug' => 'colored-hair',    'icon' => '🎨'],
        ['title' => 'مخصوص مو نچرال',        'slug' => 'natural-hair',    'icon' => '🌿'],
        ['title' => 'بوتاکس مو',             'slug' => 'hair-botox',      'icon' => '💧'],
        ['title' => 'پلکس مو',               'slug' => 'plex',            'icon' => '🔗'],
        ['title' => 'ماسک مو',               'slug' => 'hair-mask',       'icon' => '🧴'],
        ['title' => 'سرم مو',                'slug' => 'hair-serum',      'icon' => '💫'],
        ['title' => 'شامپو بدون سولفات',     'slug' => 'sulfate-free',    'icon' => '🚿'],
    ];
}

// منوهای اصلی
$mainMenu = [
    ['title' => 'خانه',       'url' => '/index.php',      'active' => $isHome],
    ['title' => 'محصولات',    'url' => '/products.php',   'active' => $currentPath === 'products.php', 'mega' => true],
    ['title' => 'انواع مو',   'url' => '/hair-types.php', 'active' => $currentPath === 'hair-types.php'],
    ['title' => 'برند ها',    'url' => '/brands.php',     'active' => $currentPath === 'brands.php'],
    ['title' => 'وبلاگ',      'url' => '/blog.php',       'active' => $currentPath === 'blog.php'],
    ['title' => 'درباره ما',  'url' => '/about.php',      'active' => $currentPath === 'about.php'],
    ['title' => 'تماس باما',  'url' => '/contact.php',    'active' => $currentPath === 'contact.php'],
];
?>

<!-- 🔒 فیکس سراسری: منوی موبایل روی دسکتاپ هرگز نباید دیده شود -->
<style>
  @media (min-width: 901px) {
    #mobileMenu,
    #menuOverlay,
    .mobile-menu,
    .mobile-overlay {
      display: none !important;
      visibility: hidden !important;
      opacity: 0 !important;
      pointer-events: none !important;
      right: -9999px !important;
      transform: none !important;
    }
  }

  /* فقط موبایل */
  @media (max-width: 900px) {
    .mobile-menu {
      display: flex !important;
    }
    .mobile-overlay {
      display: block !important;
    }
    .menu-toggle {
      display: flex !important;
    }
  }
</style>

<header id="siteHeader" class="site-header" role="banner">

  <!-- ═══════ ردیف اول: همبرگر + لوگو + جستجو + اکشن‌ها ═══════ -->
  <div class="header-top">
    <div class="header-container header-top-inner">

      <!-- 🍔 همبرگر — سمت راست کنار لوگو (فقط موبایل) -->
      <button class="icon-btn menu-toggle" id="menuToggle" type="button"
              aria-label="باز کردن منو" aria-expanded="false">
        <span></span><span></span><span></span>
      </button>

      <a href="/index.php" class="site-brand" aria-label="صفحه اصلی">
        <span class="brand-name">آرایشی</span>
        <span class="brand-sub">BEAUTY STORE</span>
      </a>

      <form class="header-search" action="/search.php" method="get" role="search">
        <input type="search" name="q" placeholder="جستجوی محصول، برند یا دسته‌بندی..."
               aria-label="جستجو" autocomplete="off">
        <button type="submit" aria-label="جستجو">
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="11" cy="11" r="6"/>
            <path d="m16 16 5 5"/>
          </svg>
        </button>
      </form>

      <div class="header-actions">

        <button class="icon-btn theme-toggle" id="themeToggle" type="button"
                aria-label="تغییر حالت روشن/تاریک">
          <svg class="sun" viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="12" cy="12" r="4"/>
            <path d="M12 2v2M12 20v2M2 12h2M20 12h2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>
          </svg>
          <svg class="moon" viewBox="0 0 24 24" aria-hidden="true">
            <path d="M20 15.5A8.5 8.5 0 0 1 8.5 4 8.5 8.5 0 1 0 20 15.5Z"/>
          </svg>
        </button>

        <a href="/cart.php" class="icon-btn cart-btn" aria-label="سبد خرید">
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M6 6h15l-1.5 9h-12z"/>
            <circle cx="9" cy="20" r="1.5"/>
            <circle cx="18" cy="20" r="1.5"/>
          </svg>
          <?php if ($cartCount > 0): ?>
            <span class="cart-badge"><?= $cartCount > 99 ? '99+' : $cartCount ?></span>
          <?php endif; ?>
        </a>

        <?php if ($isLoggedIn && $currentUser): ?>
          <a href="/auth/account.php" class="icon-btn user-btn" aria-label="حساب من"
             title="<?= e($currentUser['name'] ?: $currentUser['phone']) ?>">
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <circle cx="12" cy="8" r="4"/>
              <path d="M4 21c.8-4 3.5-6 8-6s7.2 2 8 6"/>
            </svg>
          </a>
        <?php else: ?>
          <a href="/auth/login.php" class="btn-login" aria-label="ورود / ثبت‌نام">
            <span>ورود</span>
          </a>
        <?php endif; ?>

      </div>
    </div>
  </div>

  <!-- ═══════ ردیف دوم: منو ═══════ -->
  <nav class="header-nav" aria-label="منوی اصلی">
    <div class="header-container">
      <ul class="nav-list">
        <?php foreach ($mainMenu as $item): ?>
          <li class="nav-item <?= !empty($item['mega']) ? 'has-mega' : '' ?>">

            <a href="<?= e($item['url']) ?>"
               class="nav-link <?= !empty($item['active']) ? 'active' : '' ?>">
              <?= e($item['title']) ?>
              <?php if (!empty($item['mega'])): ?>
                <svg class="chev" viewBox="0 0 24 24" aria-hidden="true">
                  <path d="m6 9 6 6 6-6"/>
                </svg>
              <?php endif; ?>
            </a>

            <?php if (!empty($item['mega'])): ?>
              <div class="mega-menu" role="menu">
                <div class="mega-inner">

                  <div class="mega-col mega-cats">
                    <div class="mega-title">دسته‌بندی محصولات</div>
                    <ul class="mega-list">
                      <?php foreach ($megaCategories as $cat): ?>
                        <li>
                          <a href="/products.php?cat=<?= e($cat['slug']) ?>">
                            <span class="mega-icon"><?= $cat['icon'] ?></span>
                            <span><?= e($cat['title']) ?></span>
                          </a>
                        </li>
                      <?php endforeach; ?>
                    </ul>
                    <a href="/products.php" class="mega-all">
                      <span>مشاهده همه محصولات</span>
                      <span aria-hidden="true">←</span>
                    </a>
                  </div>

                  <div class="mega-col mega-promo">
                    <div class="promo-card">
                      <span class="promo-badge">پیشنهاد ویژه</span>
                      <div class="promo-title">تا ۴۰٪ تخفیف</div>
                      <div class="promo-desc">روی محصولات مراقبت مو</div>
                      <a href="/products.php?cat=hair-care" class="promo-btn">مشاهده</a>
                    </div>
                  </div>

                </div>
              </div>
            <?php endif; ?>

          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </nav>

  <!-- ═══════ منوی موبایل (Drawer) ═══════ -->
  <div class="mobile-menu" id="mobileMenu" aria-hidden="true">

    <!-- هدر منو -->
    <div class="mobile-head">
      <span class="mobile-title">منوی سایت</span>
      <button class="mobile-close" id="mobileClose" type="button" aria-label="بستن">×</button>
    </div>

    <!-- لیست اصلی -->
    <ul class="mobile-list">
      <li><a href="/index.php" class="<?= $isHome ? 'active' : '' ?>">خانه</a></li>

      <li class="mobile-drop">
        <button type="button" class="mobile-drop-toggle" aria-expanded="false">
          <span>محصولات</span>
          <span class="mobile-plus">+</span>
        </button>
        <ul class="mobile-sub">
          <?php foreach ($megaCategories as $cat): ?>
            <li>
              <a href="/products.php?cat=<?= e($cat['slug']) ?>">
                <span class="mega-icon"><?= $cat['icon'] ?></span>
                <?= e($cat['title']) ?>
              </a>
            </li>
          <?php endforeach; ?>
          <li><a href="/products.php" class="mobile-all">مشاهده همه محصولات ←</a></li>
        </ul>
      </li>

      <li><a href="/hair-types.php">انواع مو</a></li>
      <li><a href="/brands.php">برند ها</a></li>
      <li><a href="/blog.php">وبلاگ</a></li>
      <li><a href="/about.php">درباره ما</a></li>
      <li><a href="/contact.php">تماس باما</a></li>

      <li class="mobile-divider"></li>

      <?php if ($isLoggedIn): ?>
        <li><a href="/auth/account.php">حساب کاربری</a></li>
        <li><a href="/auth/logout.php" class="mobile-danger">خروج</a></li>
      <?php else: ?>
        <li><a href="/auth/login.php">ورود</a></li>
        <li><a href="/auth/signup.php">ثبت‌نام</a></li>
      <?php endif; ?>
    </ul>

    <!-- ═══════ فوتر منو: امضا + شبکه‌های اجتماعی ═══════ -->
    <div class="mobile-footer">

      <!-- امضای برند -->
      <div class="mobile-brand">
        <div class="mobile-brand-logo">
          <span class="mobile-brand-name">آرایشی</span>
          <span class="mobile-brand-sub">BEAUTY STORE</span>
        </div>
        <p class="mobile-brand-desc">
          فروشگاه تخصصی لوازم آرایشی و بهداشتی با ضمانت اصالت کالا و ارسال سریع.
        </p>
      </div>

      <!-- شبکه‌های اجتماعی -->
      <div class="mobile-socials">
        <a href="#" aria-label="اینستاگرام" class="mobile-social">
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <rect x="3" y="3" width="18" height="18" rx="5"/>
            <circle cx="12" cy="12" r="4"/>
            <circle cx="17.5" cy="6.5" r="1"/>
          </svg>
        </a>
        <a href="#" aria-label="تلگرام" class="mobile-social">
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="m21 3-18 7 7 2 2 7 9-16Z"/>
            <path d="m10 12 5-4"/>
          </svg>
        </a>
        <a href="#" aria-label="واتساپ" class="mobile-social">
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <path d="M20 11.5a8 8 0 0 1-11.8 7L4 20l1.5-4A8 8 0 1 1 20 11.5Z"/>
            <path d="M8.5 8.5c.3 2 2 4 4 5"/>
          </svg>
        </a>
        <a href="#" aria-label="یوتیوب" class="mobile-social">
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <rect x="3" y="6" width="18" height="12" rx="4"/>
            <path d="m10 9 5 3-5 3Z"/>
          </svg>
        </a>
      </div>

      <!-- تماس سریع -->
      <div class="mobile-contact">
        <a href="tel:+982100000000" class="mobile-contact-item">
          <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true">
            <path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3 19.5 19.5 0 0 1-6-6 19.8 19.8 0 0 1-3-8.7A2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.3 1.8.6 2.6a2 2 0 0 1-.4 2.1L8 9.7a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.8.3 1.7.5 2.6.6a2 2 0 0 1 1.7 2Z"/>
          </svg>
          <span dir="ltr">+98 21 0000 0000</span>
        </a>
      </div>

      <!-- کپی‌رایت -->
      <div class="mobile-copy">
        © <?= date('Y') ?> <strong>NetAra</strong> <strong>V1-DEMO</strong>  — تمامی حقوق محفوظ است.
      </div>

    </div>
  </div>

  <!-- Overlay -->
  <div class="mobile-overlay" id="menuOverlay"></div>

</header>