<?php
/** UniFind - auth/register.php: đăng ký tài khoản sinh viên (chưa xác thực email). */
declare(strict_types=1);
require __DIR__ . '/../includes/init.php';

if (current_user()) {
    redirect('user/index.php');
}

$errors = [];
$form = ['full_name' => '', 'username' => '', 'email' => ''];

if (is_post()) {
    csrf_check();
    $form['full_name'] = preg_replace('/\s+/u', ' ', post_str('full_name', 100)) ?? '';
    $form['username'] = strtolower(post_str('username', 30));
    $form['email'] = strtolower(post_str('email', 150));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');

    if (mb_strlen($form['full_name']) < 2) {
        $errors['full_name'] = 'Vui lòng nhập họ và tên (ít nhất 2 ký tự).';
    }
    if (!preg_match('/^[a-z0-9_]{4,30}$/', $form['username'])) {
        $errors['username'] = 'Tên đăng nhập 4–30 ký tự, chỉ gồm chữ không dấu, số và dấu gạch dưới.';
    } elseif (q_val('SELECT COUNT(*) FROM users WHERE username = ?', [$form['username']]) > 0) {
        $errors['username'] = 'Tên đăng nhập này đã có người dùng.';
    }
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Email không hợp lệ.';
    } elseif (q_val('SELECT COUNT(*) FROM users WHERE email = ?', [$form['email']]) > 0) {
        $errors['email'] = 'Email này đã được đăng ký.';
    }
    if (($problem = password_problem($password)) !== null) {
        $errors['password'] = $problem;
    } elseif (strtolower($password) === $form['username']) {
        $errors['password'] = 'Mật khẩu không được trùng tên đăng nhập.';
    }
    if ($confirm !== $password) {
        $errors['confirm'] = 'Mật khẩu nhập lại không khớp.';
    }

    if (!$errors) {
        q('INSERT INTO users (username, email, password_hash, full_name, role, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$form['username'], $form['email'], password_hash($password, PASSWORD_DEFAULT), $form['full_name'], 'student', 'active', date('Y-m-d H:i:s')]);
        flash('success', 'Đăng ký thành công! Hãy đăng nhập để bắt đầu.');
        redirect('auth/login.php');
    }
}

$title = 'Đăng ký';
$styles = ['login'];
$scripts = ['auth'];
require __DIR__ . '/../includes/header_plain.php';

/** In một ô nhập có nhãn trên, biểu tượng và thông báo lỗi. */
function reg_field(string $name, string $label, string $ic, string $type, string $value, array $errors, string $extra = ''): void
{
    ?>
    <div class="group">
        <label class="group__label" for="<?= e($name) ?>"><?= e($label) ?></label>
        <div class="field<?= isset($errors[$name]) ? ' is-invalid' : '' ?>">
            <?= icon($ic, 'field__icon') ?>
            <input class="field__input" id="<?= e($name) ?>" name="<?= e($name) ?>" type="<?= e($type) ?>" value="<?= e($value) ?>" maxlength="150" required <?= $extra ?>>
            <?php if ($type === 'password'): ?>
                <button class="field__toggle" type="button" data-toggle="<?= e($name) ?>" aria-label="Hiện mật khẩu" aria-pressed="false">
                    <?= icon('eye', 'is-show') ?><?= icon('eye-off', 'is-hide') ?>
                </button>
            <?php endif; ?>
        </div>
        <?php if (isset($errors[$name])): ?><p class="field-error" role="alert"><?= e($errors[$name]) ?></p><?php endif; ?>
    </div>
    <?php
}
?>
<main class="auth-page">
    <?php require __DIR__ . '/../includes/auth_hero.php'; ?>

    <section class="auth-panel">
        <div class="auth-card auth-card--register">
            <h2 class="auth-card__title">Tạo tài khoản UniFind</h2>
            <p class="auth-card__sub">Đăng ký để đăng tin và tìm lại đồ thất lạc</p>

            <form class="form form--tight" method="post" action="<?= e(url('auth/register.php')) ?>" autocomplete="on" novalidate>
                <?= csrf_field() ?>
                <?php reg_field('full_name', 'Họ và tên', 'id', 'text', $form['full_name'], $errors, 'autocomplete="name" autofocus'); ?>
                <?php reg_field('username', 'Tên đăng nhập', 'user', 'text', $form['username'], $errors, 'autocomplete="username" maxlength="30" placeholder="vd: nguyenvanminh"'); ?>
                <?php reg_field('email', 'Email', 'mail', 'email', $form['email'], $errors, 'autocomplete="email"'); ?>
                <?php reg_field('password', 'Mật khẩu', 'lock', 'password', '', $errors, 'autocomplete="new-password" maxlength="64"'); ?>

                <ul class="rules" id="pw-rules" aria-live="polite">
                    <li data-rule="len">Từ 8 đến 64 ký tự</li>
                    <li data-rule="letter">Có chữ cái</li>
                    <li data-rule="digit">Có chữ số</li>
                </ul>

                <?php reg_field('confirm', 'Nhập lại mật khẩu', 'lock', 'password', '', $errors, 'autocomplete="new-password" maxlength="64"'); ?>

                <button class="btn btn--primary btn--block" type="submit">Đăng ký</button>
            </form>

            <p class="auth-card__foot">Đã có tài khoản? <a class="link link--strong" href="<?= e(url('auth/login.php')) ?>">Đăng nhập</a></p>
        </div>
    </section>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
