<?php
/** UniFind - admin/posts.php: quản lý tin đăng (ẩn / hiện / xóa). */
declare(strict_types=1);
require __DIR__ . '/../includes/init.php';

$admin = require_admin();

if (is_post()) {
    csrf_check();
    $post = q_one('SELECT id, image FROM posts WHERE id = ?', [(int) post_str('post_id', 10)]);
    $action = post_str('action', 10);
    if ($post !== null && in_array($action, ['hide', 'show', 'delete'], true)) {
        if ($action === 'delete') {
            delete_upload($post['image']);
            delete_claim_images((int) $post['id']);
            q('DELETE FROM claims WHERE post_id = ?', [$post['id']]);
            q('DELETE FROM reports WHERE post_id = ?', [$post['id']]);
            q('DELETE FROM posts WHERE id = ?', [$post['id']]);
            flash('success', 'Đã xóa tin.');
        } else {
            q('UPDATE posts SET visibility = ? WHERE id = ?', [$action === 'hide' ? 'hidden' : 'visible', $post['id']]);
            flash('success', $action === 'hide' ? 'Đã ẩn tin.' : 'Đã hiện lại tin.');
        }
    }
    redirect('admin/posts.php' . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''));
}

$f = ['q' => get_str('q'), 'type' => get_str('type', 10), 'vis' => get_str('vis', 10)];
$page = max(1, (int) get_str('page', 6));
$per = 15;
$where = ['1 = 1']; $args = [];
if ($f['q'] !== '') { $like = '%' . addcslashes($f['q'], '%_\\') . '%'; $where[] = '(p.title LIKE ? OR u.full_name LIKE ? OR u.username LIKE ?)'; array_push($args, $like, $like, $like); }
if (in_array($f['type'], ['lost', 'found'], true)) { $where[] = 'p.type = ?'; $args[] = $f['type']; }
if (in_array($f['vis'], ['visible', 'hidden'], true)) { $where[] = 'p.visibility = ?'; $args[] = $f['vis']; }
$w = implode(' AND ', $where);
$total = (int) q_val("SELECT COUNT(*) FROM posts p JOIN users u ON u.id = p.user_id WHERE $w", $args);
$off = ($page - 1) * $per;
$rows = q_all("SELECT p.*, u.full_name, u.username FROM posts p JOIN users u ON u.id = p.user_id WHERE $w ORDER BY p.created_at DESC, p.id DESC LIMIT $per OFFSET $off", $args);
$qs = http_build_query(array_filter($f, static fn ($v) => $v !== ''));

$user = $admin;
$title = 'Quản lý tin đăng';
$active = 'posts';
require __DIR__ . '/../includes/admin_header.php';
?>
<h1 class="page-title">Tin đăng</h1>
<p class="page-sub"><?= $total ?> tin. Ẩn tin để người dùng không còn nhìn thấy, hoặc xóa hẳn tin vi phạm.</p>

<form class="toolbar" method="get" action="posts.php">
    <input class="input" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Tìm theo tiêu đề, người đăng..." maxlength="100">
    <select class="select" name="type"><option value="">Mọi loại</option><option value="lost"<?= $f['type'] === 'lost' ? ' selected' : '' ?>>Mất đồ</option><option value="found"<?= $f['type'] === 'found' ? ' selected' : '' ?>>Nhặt được</option></select>
    <select class="select" name="vis"><option value="">Mọi trạng thái</option><option value="visible"<?= $f['vis'] === 'visible' ? ' selected' : '' ?>>Đang hiện</option><option value="hidden"<?= $f['vis'] === 'hidden' ? ' selected' : '' ?>>Đang ẩn</option></select>
    <button class="btn btn--primary" type="submit"><?= icon('search') ?>Lọc</button>
</form>

<div class="panel panel--flat table-wrap">
    <table class="table">
        <thead><tr><th>Tin</th><th>Người đăng</th><th>Loại</th><th>Trạng thái</th><th>Đăng lúc</th><th class="t-right">Thao tác</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $p): ?>
            <tr>
                <td><a href="<?= e(url('user/detail.php?id=' . (int) $p['id'])) ?>"><?= e($p['title']) ?></a></td>
                <td><?= e($p['full_name']) ?><br><small>@<?= e($p['username']) ?></small></td>
                <td><span class="pill <?= $p['type'] === 'lost' ? 'pill--bad' : 'pill--ok' ?>"><?= $p['type'] === 'lost' ? 'Mất đồ' : 'Nhặt được' ?></span></td>
                <td>
                    <?= $p['visibility'] === 'hidden' ? '<span class="pill pill--warn">Đang ẩn</span>' : '<span class="pill pill--ok">Đang hiện</span>' ?>
                    <?php if ($p['status'] !== 'open'): ?><span class="pill pill--mute"><?= $p['status'] === 'returned' ? 'Đã trao trả' : 'Đã đóng' ?></span><?php endif; ?>
                </td>
                <td><?= e(time_ago($p['created_at'])) ?></td>
                <td class="t-right">
                    <form class="inline-form" method="post" action="?<?= e($qs) ?>">
                        <?= csrf_field() ?><input type="hidden" name="post_id" value="<?= (int) $p['id'] ?>">
                        <button class="btn btn--ghost btn--sm" name="action" value="<?= $p['visibility'] === 'hidden' ? 'show' : 'hide' ?>" type="submit"><?= $p['visibility'] === 'hidden' ? 'Hiện lại' : 'Ẩn' ?></button>
                    </form>
                    <form class="inline-form" method="post" action="?<?= e($qs) ?>" data-confirm="Xóa hẳn tin này cùng các yêu cầu liên quan?">
                        <?= csrf_field() ?><input type="hidden" name="post_id" value="<?= (int) $p['id'] ?>">
                        <button class="btn btn--danger-ghost btn--sm" name="action" value="delete" type="submit"><?= icon('trash') ?>Xóa</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="6" class="t-center">Không có tin nào.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?= pagination($total, $page, $per, $qs) ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
