<?php
/**
 * admin/login.php
 * ورود به پنل ادمین
 */
require_once __DIR__ . '/_bootstrap.php';

if (admin_check()) {
    header('Location: /admin/index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';

    if ($user === '' || $pass === '') {
        $error = 'نام کاربری و رمز عبور را وارد کنید';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE username = :u AND is_active = 1 LIMIT 1");
            $stmt->execute([':u' => $user]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($pass, $admin['password_hash'])) {
                admin_login((int)$admin['id']);
                $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = :id")
                    ->execute([':id' => $admin['id']]);
                header('Location: /admin/index.php');
                exit;
            } else {
                $error = 'نام کاربری یا رمز عبور اشتباه است';
                usleep(300000); /* تاخیر ۰.۳ ثانیه */
            }
        } catch (Exception $e) {
            $error = 'خطای سرور. لطفاً دوباره تلاش کنید.';
        }
    }
}
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ورود به پنل مدیریت | آرایشی</title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" type="image/svg+xml" href="/assets/svg/favicon.svg">
<style>
* { box-sizing: border-box; }
body {
    font-family: Tahoma, 'IRANYekanX', sans-serif;
    background: linear-gradient(135deg, #fdf5f8 0%, #fff 100%);
    min-height: 100vh;
    display: grid;
    place-items: center;
    margin: 0;
    padding: 20px;
    color: #1f1a1e;
}
.admin-login {
    background: #fff;
    padding: 44px 40px 36px;
    border-radius: 22px;
    box-shadow: 0 20px 60px rgba(179, 42, 101, .12);
    border: 1px solid #eee7ec;
    width: 100%;
    max-width: 420px;
    position: relative;
    overflow: hidden;
}
.admin-login::before {
    content: "";
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 4px;
    background: linear-gradient(90deg, #b32a65, #e879a8, #b32a65);
}
.admin-login .logo {
    text-align: center;
    margin-bottom: 26px;
}
.admin-login .logo h1 {
    margin: 0 0 4px;
    font-size: 1.5rem;
    font-weight: 900;
    color: #b32a65;
}
.admin-login .logo p {
    margin: 0;
    font-size: .82rem;
    color: #7a7080;
}
.admin-login label {
    display: block;
    margin-bottom: 6px;
    font-size: .85rem;
    font-weight: 700;
    color: #3a2a35;
}
.admin-login input {
    width: 100%;
    height: 48px;
    padding: 0 14px;
    margin-bottom: 16px;
    border: 1.5px solid #eee7ec;
    border-radius: 10px;
    background: #faf5f8;
    font-family: inherit;
    font-size: .9rem;
    outline: none;
    transition: 0.2s ease;
}
.admin-login input:focus {
    border-color: #b32a65;
    background: #fff;
    box-shadow: 0 0 0 3px rgba(179, 42, 101, .1);
}
.admin-login button {
    width: 100%;
    height: 50px;
    border: 0;
    background: #b32a65;
    color: #fff;
    border-radius: 10px;
    font-family: inherit;
    font-size: 1rem;
    font-weight: 800;
    cursor: pointer;
    transition: 0.2s ease;
    margin-top: 4px;
}
.admin-login button:hover {
    background: #9a2457;
    transform: translateY(-1px);
    box-shadow: 0 10px 20px -10px rgba(179, 42, 101, .5);
}
.admin-login .error {
    background: #fff1f4;
    color: #a01638;
    padding: 12px 16px;
    border-radius: 10px;
    margin-bottom: 18px;
    font-size: .85rem;
    border: 1px solid #ffd4dd;
    font-weight: 600;
}
.admin-login .back {
    text-align: center;
    margin-top: 18px;
    padding-top: 16px;
    border-top: 1px dashed #eee7ec;
}
.admin-login .back a {
    color: #7a7080;
    font-size: .82rem;
    text-decoration: none;
}
.admin-login .back a:hover { color: #b32a65; }
</style>
</head>
<body>
<form class="admin-login" method="post" autocomplete="off">
    <div class="logo">
        <h1>🔐 پنل مدیریت</h1>
        <p>آرایشی — Beauty Store</p>
    </div>

    <?php if ($error !== ''): ?>
        <div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <label for="username">نام کاربری</label>
    <input type="text" id="username" name="username" required autofocus
           value="<?= htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

    <label for="password">رمز عبور</label>
    <input type="password" id="password" name="password" required>

    <button type="submit">ورود به پنل</button>

    <div class="back">
        <a href="/">← بازگشت به فروشگاه</a>
    </div>
</form>
</body>
</html>