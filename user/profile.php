<?php
/** UniFind - user/profile.php: hồ sơ cá nhân (sửa họ tên, số điện thoại, đổi mật khẩu). */
declare(strict_types=1);
require __DIR__ . '/../includes/init.php';

$user = require_login();

$errors = ['info' => [], 'pw' => []];
$form = ['full_name' => $user['full_name'], 'phone' => (string) $user['phone']];

if (is_post()) {
    csrf_check();
    $action = post_str('action', 10);

    if ($action === 'info') {
        $form['full_name'] = preg_replace('/\s+/u', ' ', post_str('full_name', 100)) ?? '';
        $phone = preg_replace('/[\s.\-]/', '', post_str('phone', 20)) ?? '';
        $form['phone'] = $phone;

        if (mb_strlen($form['full_name']) < 2) { $errors['info']['full_name'] = 'Họ và tên cần từ 2 đến 100 ký tự.'; }
        if ($phone !== '' && !preg_match('/^(0|\+84)[0-9]{9}$/', $phone)) { $errors['info']['phone'] = 'Số điện thoại không hợp lệ (ví dụ 0912345678).'; }

        if (!$errors['info']) {
            q('UPDATE users SET full_name = ?, phone = ? WHERE id = ?', [$form['full_name'], $phone !== '' ? $phone : null, $user['id']]);
            flash('success', 'Đã cập nhật thông tin cá nhân.');
            redirect('user/profile.php');
        }
    }

    if ($action === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify($current, $user['password_hash'])) {
            $errors['pw']['current_password'] = 'Mật khẩu hiện tại không đúng.';
        }
        if (($problem = password_problem($new)) !== null) {
            $errors['pw']['new_password'] = $problem;
        } elseif ($new === $current) {
            $errors['pw']['new_password'] = 'Mật khẩu mới phải khác mật khẩu hiện tại.';
        }
        if ($confirm !== $new) {
            $errors['pw']['confirm_password'] = 'Mật khẩu nhập lại không khớp.';
        }
        if (!$errors['pw']) {
            q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true); // làm mới phiên sau khi đổi mật khẩu
            flash('success', 'Đã đổi mật khẩu.');
            redirect('user/profile.php');
        }
    }
}

$stats = [
    'posts'   => (int) q_val('SELECT COUNT(*) FROM posts WHERE user_id = ?', [$user['id']]),
    'returned' => (int) q_val("SELECT COUNT(*) FROM posts WHERE user_id = ? AND status = 'returned'", [$user['id']]),
];
$displayName = $user['full_name'];
$initial = mb_strtoupper(mb_substr($displayName, 0, 1));

/** Một ô nhập trong form hồ sơ. */
function pf(string $id, string $label, string $ic, string $value, array $errs, string $attrs = '', string $hint = '', string $type = 'text', string $cls = ''): void
{
    ?>
    <div class="group">
        <label class="group__label" for="<?= e($id) ?>"><?= e($label) ?></label>
        <div class="field<?= isset($errs[$id]) ? ' is-invalid' : '' ?><?= $cls ?>">
            <?= icon($ic, 'field__icon') ?>
            <input class="field__input" id="<?= e($id) ?>" name="<?= e($id) ?>" type="<?= e($type) ?>" value="<?= e($value) ?>" <?= $attrs ?>>
        </div>
        <?php if (isset($errs[$id])): ?><p class="field-error" role="alert"><?= e($errs[$id]) ?></p><?php endif; ?>
        <?php if ($hint !== ''): ?><p class="group__hint"><?= e($hint) ?></p><?php endif; ?>
    </div>
    <?php
}

$title = 'Hồ sơ cá nhân';
$styles = ['profile'];
$active = 'none';
require __DIR__ . '/../includes/header.php';
?>
<main class="profile">
    <h1 class="profile__title">Hồ sơ cá nhân</h1>
    <p class="profile__sub">Quản lý thông tin tài khoản và bảo mật của bạn.</p>
    <?= render_flashes() ?>

    <div class="profile__grid">
        <aside class="panel profile-card">
            <span class="profile-card__avatar" aria-hidden="true"><?= e($initial) ?></span>
            <h2 class="profile-card__name"><?= e($displayName) ?></h2>
            <p class="profile-card__email">@<?= e($user['username']) ?></p>
            <span class="pill pill--ok"><?= icon('check') ?><?= $user['role'] === 'admin' ? 'Quản trị viên' : 'Sinh viên' ?></span>
            <dl class="profile-card__facts">
                <div><dt>Email</dt><dd><?= e($user['email']) ?></dd></div>
                <div><dt>Số điện thoại</dt><dd><?= $user['phone'] ? e($user['phone']) : 'Chưa cập nhật' ?></dd></div>
                <div><dt>Tin đã đăng</dt><dd><?= $stats['posts'] ?></dd></div>
                <div><dt>Đã trao trả</dt><dd><?= $stats['returned'] ?></dd></div>
                <div><dt>Tham gia</dt><dd><?= e(fmt_date($user['created_at'])) ?></dd></div>
            </dl>
        </aside>

        <div class="profile__forms">
            <section class="panel" aria-labelledby="t-info">
                <h2 class="panel__title" id="t-info">Thông tin cá nhân</h2>
                <form class="form" method="post" action="profile.php" novalidate>
                    <?= csrf_field() ?><input type="hidden" name="action" value="info">
                    <?php pf('full_name', 'Họ và tên', 'id', $form['full_name'], $errors['info'], 'maxlength="100" autocomplete="name" required'); ?>
                    <?php pf('username_ro', 'Tên đăng nhập', 'user', $user['username'], [], 'readonly tabindex="-1"', 'Tên đăng nhập không thể thay đổi.', 'text', ' is-readonly'); ?>
                    <?php pf('email_ro', 'Email', 'mail', $user['email'], [], 'readonly tabindex="-1"', '', 'text', ' is-readonly'); ?>
                    <?php pf('phone', 'Số điện thoại', 'phone', $form['phone'], $errors['info'], 'maxlength="20" autocomplete="tel" placeholder="Ví dụ 0912345678"', 'Không bắt buộc. Chỉ dùng để điền sẵn khi bạn gửi hoặc chấp nhận yêu cầu nhận đồ.', 'tel'); ?>
                    <div class="form__actions"><button class="btn btn--primary" type="submit">Lưu thay đổi</button></div>
                </form>
            </section>

            <section class="panel" aria-labelledby="t-pw">
                <h2 class="panel__title" id="t-pw">Đổi mật khẩu</h2>
                <form class="form" method="post" action="profile.php" autocomplete="off" novalidate>
                    <?= csrf_field() ?><input type="hidden" name="action" value="password">
                    <?php pf('current_password', 'Mật khẩu hiện tại', 'lock', '', $errors['pw'], 'maxlength="64" autocomplete="current-password" required', '', 'password'); ?>
                    <?php pf('new_password', 'Mật khẩu mới', 'lock', '', $errors['pw'], 'maxlength="64" autocomplete="new-password" required', 'Từ 8 ký tự, gồm cả chữ và số.', 'password'); ?>
                    <?php pf('confirm_password', 'Nhập lại mật khẩu mới', 'lock', '', $errors['pw'], 'maxlength="64" autocomplete="new-password" required', '', 'password'); ?>
                    <div class="form__actions"><button class="btn btn--primary" type="submit">Đổi mật khẩu</button></div>
                </form>
            </section>
        </div>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
