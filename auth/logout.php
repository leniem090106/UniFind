<?php
/** UniFind - auth/logout.php: đăng xuất (chỉ nhận POST kèm mã CSRF, tránh bị ép đăng xuất bằng đường link). */
declare(strict_types=1);
require __DIR__ . '/../includes/init.php';

if (is_post()) {
    csrf_check();
    logout_user();
    session_start();
    flash('success', 'Bạn đã đăng xuất.');
}
redirect('auth/login.php');
