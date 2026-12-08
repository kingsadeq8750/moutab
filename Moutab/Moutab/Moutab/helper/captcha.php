<?php
/**
 * helpers/captcha.php
 * کپچای SVG بدون نیاز به GD
 */

function captcha_generate(int $length = 5): string {
    // حذف کاراکترهای مشابه: 0/O, 1/I/l
    $chars = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
    $code = '';
    $max = strlen($chars) - 1;
    
    for ($i = 0; $i < $length; $i++) {
        $code .= $chars[random_int(0, $max)];
    }
    
    $_SESSION['captcha_code'] = $code;
    $_SESSION['captcha_time'] = time();
    
    return $code;
}

function captcha_verify(string $input): bool {
    if (empty($_SESSION['captcha_code']) || empty($_SESSION['captcha_time'])) {
        return false;
    }
    
    // انقضای ۳ دقیقه
    if (time() - $_SESSION['captcha_time'] > 180) {
        unset($_SESSION['captcha_code'], $_SESSION['captcha_time']);
        return false;
    }
    
    $valid = hash_equals(
        strtoupper($_SESSION['captcha_code']),
        strtoupper(trim($input))
    );
    
    // یک‌بارمصرف
    unset($_SESSION['captcha_code'], $_SESSION['captcha_time']);
    
    return $valid;
}

function captcha_image(): void {
    $code = captcha_generate();
    
    header('Content-Type: image/svg+xml; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $width = 150;
    $height = 50;
    
    // رنگ‌های ملایم
    $colors = ['#b32a65', '#5a3d4d', '#7a5566', '#3a2a35'];
    
    echo '<?xml version="1.0" encoding="UTF-8"?>';
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="' . $width . '" height="' . $height . '" viewBox="0 0 ' . $width . ' ' . $height . '">';
    
    // پس‌زمینه
    echo '<rect width="100%" height="100%" fill="#fafafa"/>';
    
    // خطوط نویز
    for ($i = 0; $i < 6; $i++) {
        $x1 = random_int(0, $width);
        $y1 = random_int(0, $height);
        $x2 = random_int(0, $width);
        $y2 = random_int(0, $height);
        $color = $colors[array_rand($colors)];
        echo '<line x1="' . $x1 . '" y1="' . $y1 . '" x2="' . $x2 . '" y2="' . $y2 . '" stroke="' . $color . '" stroke-width="1" opacity="0.3"/>';
    }
    
    // نقاط نویز
    for ($i = 0; $i < 40; $i++) {
        $cx = random_int(0, $width);
        $cy = random_int(0, $height);
        echo '<circle cx="' . $cx . '" cy="' . $cy . '" r="1" fill="#ddd"/>';
    }
    
    // متن کد
    $x = 18;
    $len = strlen($code);
    $stepX = ($width - 30) / $len;
    
    for ($i = 0; $i < $len; $i++) {
        $y = random_int(33, 40);
        $rotate = random_int(-20, 20);
        $color = $colors[array_rand($colors)];
        
        echo '<text x="' . round($x) . '" y="' . $y . '" ';
        echo 'font-family="Courier New, monospace" font-size="26" font-weight="bold" ';
        echo 'fill="' . $color . '" ';
        echo 'transform="rotate(' . $rotate . ' ' . round($x) . ' ' . $y . ')" ';
        echo 'text-anchor="middle">';
        echo htmlspecialchars($code[$i]);
        echo '</text>';
        
        $x += $stepX;
    }
    
    echo '</svg>';
}