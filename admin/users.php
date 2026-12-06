<?php
/** UniFind - admin/users.php: quản lý người dùng (khóa / mở khóa). */
declare(strict_types=1);
require __DIR__ . '/../includes/init.php';

$admin = require_admin();

if (is_post()) {
    csrf_check();
    $target = q_one('SELECT id, role, status FROM users WHERE id = ?', [(int) post_str('user_id', 10)]);
    $action = post_str('action', 10);
    if ($target === null || $target['role'] === 'admin' || (int) $target['id'] === (int) $admin['id']) {
        flash('error', 'Không thể thao tác với tài khoản quản trị.');
    } elseif (in_array($action, ['lock', 'unlock'], true)) {
        q('UPDATE users SET status = ? WHERE id = ?', [$action === 'lock' ? 'locked' : 'active', $target['id']]);
        flash('success', $action === 'lock' ? 'Đã khóa tài khoản. Người này bị đăng xuất ngay ở lần thao tác kế tiếp.' : 'Đã mở khóa tài khoản.');
    }
    redirect('admin/users.php' . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''));
}

$f = ['q' => get_str('q'), 'status' => get_str('status', 10)];
$page = max(1, (int) get_str('page', 6));
$per = 15;
$where = ["role = 'student'"]; $args = [];
if ($f['q'] !== '') { $like = '%' . addcslashes($f['q'], '%_\\') . '%'; $where[] = '(full_name LIKE ? OR username LIKE ? OR email LIKE ?)'; array_push($args, $like, $like, $like); }
if (in_array($f['status'], ['active', 'locked'], true)) { $where[] = 'status = ?'; $args[] = $f['status']; }
$w = implode(' AND ', $where);
$total = (int) q_val("SELECT COUNT(*) FROM users WHERE $w", $args);
$off = ($page - 1) * $per;
$rows = q_all("SELECT u.*, (SELECT COUNT(*) FROM posts p WHERE p.user_id = u.id) AS post_count FROM users u WHERE $w ORDER BY u.created_at DESC, u.id DESC LIMIT $per OFFSET $off", $args);
$qs = http_build_query(array_filter($f, static fn ($v) => $v !== ''));

$user = $admin;
$title = 'Quản lý người dùng';
$active = 'users';
require __DIR__ . '/../includes/admin_header.php';
?>
<h1 class="page-title">Người dùng</h1>
<p class="page-sub"><?= $total ?> tài khoản sinh viên. Tài khoản bị khóa không đăng nhập được.</p>

<form class="toolbar" method="get" action="users.php">
    <input class="input" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Tìm theo tên, tên đăng nhập, email..." maxlength="100">
    <select class="select" name="status"><option value="">Mọi trạng thái</option><option value="active"<?= $f['status'] === 'active' ? ' selected' : '' ?>>Đang hoạt động</option><option value="locked"<?= $f['status'] === 'locked' ? ' selected' : '' ?>>Đã khóa</option></select>
    <button class="btn btn--primary" type="submit"><?= icon('search') ?>Lọc</button>
</form>

<div class="panel panel--flat table-wrap">
    <table class="table">
        <thead><tr><th>Người dùng</th><th>Email</th><th>Số tin</th><th>Ngày tham gia</th><th>Trạng thái</th><th class="t-right">Thao tác</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $u): ?>
            <tr>
                <td><strong><?= e($u['full_name']) ?></strong><br><small>@<?= e($u['username']) ?></small></td>
                <td><?= e($u['email']) ?></td>
                <td><?= (int) $u['post_count'] ?></td>
                <td><?= e(fmt_date($u['created_at'])) ?></td>
                <td><?= $u['status'] === 'locked' ? '<span class="pill pill--bad">Đã khóa</span>' : '<span class="pill pill--ok">Hoạt động</span>' ?></td>
                <td class="t-right">
                    <form class="inline-form" method="post" action="?<?= e($qs) ?>"<?= $u['status'] === 'active' ? ' data-confirm="Khóa tài khoản này?"' : '' ?>>
                        <?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                        <?php if ($u['status'] === 'active'): ?>
                            <button class="btn btn--danger-ghost btn--sm" name="action" value="lock" type="submit"><?= icon('lock') ?>Khóa</button>
                        <?php else: ?>
                            <button class="btn btn--ok btn--sm" name="action" value="unlock" type="submit">Mở khóa</button>
                        <?php endif; ?>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="6" class="t-center">Không có người dùng nào.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?= pagination($total, $page, $per, $qs) ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
