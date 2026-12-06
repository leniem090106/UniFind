<?php
/** UniFind - auth/login.php: đăng nhập bằng tên đăng nhập hoặc email. */
declare(strict_types=1);
require __DIR__ . '/../includes/init.php';

if (current_user()) {
    redirect('user/index.php');
}

$error = '';
$ident = '';

if (is_post()) {
    csrf_check();
    $ident = strtolower(post_str('ident', 150));
    $password = (string) ($_POST['password'] ?? '');
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    $since = date('Y-m-d H:i:s', time() - 900); // 15 phút gần nhất

    // Khóa theo địa chỉ IP: sai từ 5 lần trong 15 phút thì chặn mọi lần đăng nhập (dù dùng tài khoản nào, kể cả nhập đúng)
    $fails = (int) q_val('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at >= ?', [$ip, $since]);

    if ($fails >= 5) {
        // Lần sai thứ 5 gần nhất hết hạn khi quá 15 phút -> đó là lúc mở khóa
        $fifth = (string) q_val('SELECT created_at FROM login_attempts WHERE ip = ? AND created_at >= ? ORDER BY created_at DESC LIMIT 1 OFFSET 4', [$ip, $since]);
        $wait = max(1, (int) ceil((strtotime($fifth) + 900 - time()) / 60));
        $error = 'Bạn đã nhập sai quá 5 lần nên tạm thời bị khóa đăng nhập. Vui lòng thử lại sau khoảng ' . $wait . ' phút.';
    } elseif ($ident === '' || $password === '' || strlen($password) > 200) {
        $error = 'Vui lòng nhập tên đăng nhập/email và mật khẩu.';
    } else {
        $user = q_one('SELECT * FROM users WHERE username = ? OR email = ?', [$ident, $ident]);
        // Luôn băm một lần dù không có tài khoản, để không dò được tài khoản nào tồn tại qua thời gian phản hồi
        $hash = $user['password_hash'] ?? '$2y$10$abcdefghijklmnopqrstuuYrQ3a5Qm1o2xXwq0m1zU1x7wQeW0uEa';
        $ok = password_verify($password, $hash) && $user !== null;

        if (!$ok) {
            q('INSERT INTO login_attempts (ident, ip, created_at) VALUES (?, ?, ?)', [$ident, $ip, date('Y-m-d H:i:s')]);
            $error = 'Tên đăng nhập/email hoặc mật khẩu không đúng.';
        } elseif ($user['status'] !== 'active') {
            $error = 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.';
        } else {
            if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
                q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
            }
            q('DELETE FROM login_attempts WHERE ip = ?', [$ip]);
            login_user($user);

            if ($user['role'] === 'admin') {
                redirect('admin/index.php');
            }
            $back = safe_return((string) ($_SESSION['intended'] ?? ''));
            unset($_SESSION['intended']);
            redirect($back ?? 'user/index.php');
        }
    }
}

$title = 'Đăng nhập';
$styles = ['login'];
$scripts = ['auth'];
require __DIR__ . '/../includes/header_plain.php';
?>
<main class="auth-page">
    <?php require __DIR__ . '/../includes/auth_hero.php'; ?>

    <section class="auth-panel">
        <div class="auth-card">
            <h2 class="auth-card__title">Chào mừng bạn đến với UniFind</h2>
            <p class="auth-card__sub">Đăng nhập để sử dụng UniFind</p>

            <?= render_flashes() ?>
            <?php if ($error !== ''): ?>
                <div class="alert alert--error" role="alert"><?= icon('alert') ?><span><?= e($error) ?></span></div>
            <?php endif; ?>

            <form class="form" method="post" action="<?= e(url('auth/login.php')) ?>" autocomplete="on" novalidate>
                <?= csrf_field() ?>

                <label class="field">
                    <span class="sr-only">Tên đăng nhập hoặc email</span>
                    <?= icon('mail', 'field__icon') ?>
                    <input class="field__input" type="text" name="ident" value="<?= e($ident) ?>" placeholder="Tên đăng nhập hoặc Email"
                           autocomplete="username" maxlength="150" required autofocus>
                </label>

                <label class="field">
                    <span class="sr-only">Mật khẩu</span>
                    <?= icon('lock', 'field__icon') ?>
                    <input class="field__input" type="password" name="password" id="password" placeholder="Mật khẩu"
                           autocomplete="current-password" maxlength="64" required>
                    <button class="field__toggle" type="button" data-toggle="password" aria-label="Hiện mật khẩu" aria-pressed="false">
                        <?= icon('eye', 'is-show') ?><?= icon('eye-off', 'is-hide') ?>
                    </button>
                </label>

                <button class="btn btn--primary btn--block" type="submit">Đăng nhập</button>
            </form>

            <div class="divider"><span>Hoặc</span></div>
            <p class="auth-card__foot">Chưa có tài khoản? <a class="link link--strong" href="<?= e(url('auth/register.php')) ?>">Đăng ký</a></p>
        </div>
    </section>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
