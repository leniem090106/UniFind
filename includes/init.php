<?php
/**
 * UniFind - init.php: mọi trang PHP đều gọi file này đầu tiên.
 * Việc làm: nạp cấu hình, mở phiên đăng nhập an toàn, gửi header bảo mật, kết nối CSDL, nạp hàm dùng chung.
 */
declare(strict_types=1);

define('UF_ROOT', dirname(__DIR__));

$GLOBALS['uf_config'] = require UF_ROOT . '/config/config.php';

function cfg(string $key, mixed $default = null): mixed
{
    return $GLOBALS['uf_config'][$key] ?? $default;
}

date_default_timezone_set((string) cfg('timezone', 'Asia/Ho_Chi_Minh'));
mb_internal_encoding('UTF-8');
error_reporting(E_ALL);
ini_set('display_errors', cfg('debug') ? '1' : '0');
ini_set('log_errors', '1');

// ---- Header bảo mật ----
header_remove('X-Powered-By');
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
header('Cache-Control: no-store');

// ---- Phiên đăng nhập ----
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_name('uf_sid');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
ini_set('session.use_strict_mode', '1');
session_start();
if (isset($_SESSION['last_seen']) && time() - (int) $_SESSION['last_seen'] > 7200) { // 2 giờ không hoạt động
    $_SESSION = [];
    session_regenerate_id(true);
}
$_SESSION['last_seen'] = time();

require __DIR__ . '/functions.php';
