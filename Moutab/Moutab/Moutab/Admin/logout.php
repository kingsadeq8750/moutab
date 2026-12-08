<?php
require_once __DIR__ . '/_bootstrap.php';
admin_logout();
header('Location: /admin/login.php');
exit;