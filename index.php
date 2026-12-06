<?php
/** UniFind - index.php: trang đầu tiên của website. Đã đăng nhập -> trang chủ, chưa -> trang đăng nhập. */
declare(strict_types=1);
require __DIR__ . '/includes/init.php';

redirect(current_user() ? 'user/index.php' : 'auth/login.php');
