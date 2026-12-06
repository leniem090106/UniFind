<?php
/**
 * UniFind - admin_header.php: khung trang quản trị (thanh bên + nội dung).
 * Trang cần đặt trước: $user (quản trị viên), $title, $active (index|posts|users|reports).
 * Kết thúc trang bằng admin_footer.php.
 */
$bodyClass = 'page-admin';
$styles = ['app', 'admin'];
require __DIR__ . '/header_plain.php';
$pendingReports = (int) q_val("SELECT COUNT(*) FROM reports WHERE status = 'pending'");
$menu = [
    'index'   => ['index.php',   'grid', 'Tổng quan'],
    'posts'   => ['posts.php',   'list', 'Tin đăng'],
    'users'   => ['users.php',   'users', 'Người dùng'],
    'reports' => ['reports.php', 'flag', 'Báo cáo'],
];
?>
<div class="admin">
    <aside class="admin__side">
        <a class="brand" href="<?= e(url('admin/index.php')) ?>">
            <?= icon('cap', 'brand__icon') ?><span class="brand__name">UniFind</span>
        </a>
        <p class="admin__tag">Quản trị</p>
        <nav class="admin__nav" aria-label="Menu quản trị">
            <?php foreach ($menu as $key => [$file, $ic, $label]): ?>
                <a class="admin__link<?= $active === $key ? ' is-active' : '' ?>" href="<?= e(url('admin/' . $file)) ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>>
                    <?= icon($ic) ?><span><?= e($label) ?></span>
                    <?php if ($key === 'reports' && $pendingReports > 0): ?><span class="admin__count"><?= $pendingReports ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="admin__foot">
            <a class="admin__link" href="<?= e(url('user/index.php')) ?>"><?= icon('back') ?><span>Về trang người dùng</span></a>
            <form method="post" action="<?= e(url('auth/logout.php')) ?>">
                <?= csrf_field() ?>
                <button class="admin__link admin__link--btn" type="submit"><?= icon('logout') ?><span>Đăng xuất</span></button>
            </form>
        </div>
    </aside>
    <main class="admin__main">
        <?= render_flashes() ?>
