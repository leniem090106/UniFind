<?php
/** UniFind - admin/reports.php: xử lý báo cáo tin vi phạm. */
declare(strict_types=1);
require __DIR__ . '/../includes/init.php';

$admin = require_admin();

if (is_post()) {
    csrf_check();
    $report = q_one("SELECT id, post_id FROM reports WHERE id = ? AND status = 'pending'", [(int) post_str('report_id', 10)]);
    $action = post_str('action', 10);
    if ($report === null) {
        flash('error', 'Báo cáo này đã được xử lý.');
    } elseif ($action === 'hide') {
        q("UPDATE posts SET visibility = 'hidden' WHERE id = ?", [$report['post_id']]);
        q("UPDATE reports SET status = 'resolved' WHERE post_id = ? AND status = 'pending'", [$report['post_id']]);
        flash('success', 'Đã ẩn tin vi phạm và đóng các báo cáo liên quan.');
    } elseif ($action === 'dismiss') {
        q("UPDATE reports SET status = 'dismissed' WHERE id = ?", [$report['id']]);
        flash('success', 'Đã bỏ qua báo cáo.');
    }
    redirect('admin/reports.php' . (($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : ''));
}

$status = get_str('status', 10);
if (!in_array($status, ['pending', 'resolved', 'dismissed', 'all'], true)) { $status = 'pending'; }
$where = $status === 'all' ? '1 = 1' : 'r.status = ?';
$rows = q_all(
    "SELECT r.*, p.title AS post_title, p.visibility, ou.full_name AS owner_name, ru.full_name AS reporter_name
     FROM reports r JOIN posts p ON p.id = r.post_id JOIN users ou ON ou.id = p.user_id JOIN users ru ON ru.id = r.user_id
     WHERE $where ORDER BY r.created_at DESC, r.id DESC LIMIT 100",
    $status === 'all' ? [] : [$status]
);
$tabs = ['pending' => 'Chờ xử lý', 'resolved' => 'Đã xử lý', 'dismissed' => 'Đã bỏ qua', 'all' => 'Tất cả'];

$user = $admin;
$title = 'Báo cáo vi phạm';
$active = 'reports';
require __DIR__ . '/../includes/admin_header.php';
?>
<h1 class="page-title">Báo cáo vi phạm</h1>
<p class="page-sub">Xem nội dung bị báo cáo và quyết định ẩn tin hoặc bỏ qua.</p>

<nav class="tabs" aria-label="Lọc báo cáo">
    <?php foreach ($tabs as $k => $lb): ?><a class="<?= $status === $k ? 'is-active' : '' ?>" href="?status=<?= e($k) ?>"><?= e($lb) ?></a><?php endforeach; ?>
</nav>

<?php if (!$rows): ?>
    <div class="empty"><?= icon('check') ?><strong>Không có báo cáo nào</strong>Mọi thứ đều ổn.</div>
<?php else: ?>
    <div class="rows">
        <?php foreach ($rows as $r): ?>
            <article class="row-card row-card--report">
                <div>
                    <a class="row-card__title" href="<?= e(url('user/detail.php?id=' . (int) $r['post_id'])) ?>"><?= e($r['post_title']) ?></a>
                    <div class="row-card__meta">
                        <span class="pill pill--warn"><?= e($r['reason']) ?></span>
                        <span>Người đăng: <strong><?= e($r['owner_name']) ?></strong></span>
                        <span>Người báo cáo: <strong><?= e($r['reporter_name']) ?></strong></span>
                        <span><?= e(time_ago($r['created_at'])) ?></span>
                        <?php if ($r['visibility'] === 'hidden'): ?><span class="pill pill--mute">Tin đang ẩn</span><?php endif; ?>
                    </div>
                    <p class="row-card__msg"><?= e($r['detail']) ?></p>
                </div>
                <div class="row-card__act">
                    <?php if ($r['status'] === 'pending'): ?>
                        <form class="inline-form" method="post" action="?status=<?= e($status) ?>">
                            <?= csrf_field() ?><input type="hidden" name="report_id" value="<?= (int) $r['id'] ?>">
                            <button class="btn btn--danger-ghost btn--sm" name="action" value="hide" type="submit">Ẩn tin</button>
                            <button class="btn btn--ghost btn--sm" name="action" value="dismiss" type="submit">Bỏ qua</button>
                        </form>
                    <?php else: ?>
                        <span class="pill <?= $r['status'] === 'resolved' ? 'pill--ok' : 'pill--mute' ?>"><?= $r['status'] === 'resolved' ? 'Đã xử lý' : 'Đã bỏ qua' ?></span>
                    <?php endif; ?>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
