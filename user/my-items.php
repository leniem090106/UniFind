<?php
/** UniFind - user/my-items.php: Đồ dùng của tôi (tin của tôi + yêu cầu nhận đồ). */
declare(strict_types=1);
require __DIR__ . '/../includes/init.php';

$user = require_login();
$uid = (int) $user['id'];

$tabs = ['dang-mo' => 'Đang mở', 'da-tra' => 'Đã trao trả', 'da-dong' => 'Đã đóng', 'nhan' => 'Yêu cầu nhận', 'gui' => 'Yêu cầu tôi gửi'];
$tab = get_str('tab', 12);
if (!isset($tabs[$tab])) { $tab = 'dang-mo'; }

// ---------- Xử lý thao tác (POST) ----------
if (is_post()) {
    csrf_check();
    $action = post_str('action', 20);
    $back = 'user/my-items.php?tab=' . $tab;

    if (in_array($action, ['returned', 'closed', 'delete'], true)) {
        $post = q_one('SELECT id, image FROM posts WHERE id = ? AND user_id = ?', [(int) post_str('post_id', 10), $uid]);
        if ($post === null) {
            abort(404);
        }
        if ($action === 'delete') {
            delete_upload($post['image']);
            delete_claim_images((int) $post['id']);
            q('DELETE FROM claims WHERE post_id = ?', [$post['id']]);
            q('DELETE FROM reports WHERE post_id = ?', [$post['id']]);
            q('DELETE FROM posts WHERE id = ?', [$post['id']]);
            flash('success', 'Đã xóa tin.');
        } else {
            q("UPDATE posts SET status = ? WHERE id = ? AND status = 'open'", [$action, $post['id']]);
            if ($action === 'returned') {
                // Tin đã xong: các yêu cầu còn chờ không còn ý nghĩa
                q("UPDATE claims SET status = 'rejected' WHERE post_id = ? AND status = 'pending'", [$post['id']]);
            }
            flash('success', $action === 'returned' ? 'Đã đánh dấu đã trao trả.' : 'Đã đóng tin.');
        }
    } elseif (in_array($action, ['accept', 'reject'], true)) {
        $ownerContact = post_str('owner_contact', 200);
        $claim = q_one(
            "SELECT c.id FROM claims c JOIN posts p ON p.id = c.post_id WHERE c.id = ? AND p.user_id = ? AND c.status = 'pending' AND p.status = 'open'",
            [(int) post_str('claim_id', 10), $uid]
        );
        if ($claim === null) {
            flash('error', 'Yêu cầu này không còn ở trạng thái chờ xử lý.');
        } elseif ($action === 'accept' && mb_strlen($ownerContact) < 5) {
            flash('error', 'Hãy ghi cách liên hệ chính xác của bạn (số điện thoại, Zalo hoặc link Facebook) để người kia liên hệ được.');
        } else {
            q('UPDATE claims SET status = ?, owner_contact = ? WHERE id = ?', [$action === 'accept' ? 'accepted' : 'rejected', $action === 'accept' ? $ownerContact : null, $claim['id']]);
            flash('success', $action === 'accept' ? 'Đã chấp nhận. Người gửi sẽ thấy cách liên hệ bạn vừa ghi.' : 'Đã từ chối yêu cầu.');
        }
    }
    redirect($back);
}

// ---------- Số liệu cho tab ----------
$counts = ['dang-mo' => 0, 'da-tra' => 0, 'da-dong' => 0];
foreach (q_all('SELECT status, COUNT(*) AS n FROM posts WHERE user_id = ? GROUP BY status', [$uid]) as $r) {
    $key = ['open' => 'dang-mo', 'returned' => 'da-tra', 'closed' => 'da-dong'][$r['status']] ?? null;
    if ($key) { $counts[$key] = (int) $r['n']; }
}
$counts['nhan'] = pending_claims_for($uid);

$rows = [];
if (isset($counts[$tab]) && in_array($tab, ['dang-mo', 'da-tra', 'da-dong'], true)) {
    $status = ['dang-mo' => 'open', 'da-tra' => 'returned', 'da-dong' => 'closed'][$tab];
    $rows = q_all(
        "SELECT p.*, l.name AS location_name,
                (SELECT COUNT(*) FROM claims c WHERE c.post_id = p.id AND c.status = 'pending') AS pending_claims
         FROM posts p JOIN locations l ON l.id = p.location_id
         WHERE p.user_id = ? AND p.status = ? ORDER BY p.created_at DESC, p.id DESC",
        [$uid, $status]
    );
} elseif ($tab === 'nhan') {
    $rows = q_all(
        "SELECT c.*, p.title AS post_title, p.id AS post_id, p.image AS post_image, p.status AS post_status,
                u.full_name AS who
         FROM claims c JOIN posts p ON p.id = c.post_id JOIN users u ON u.id = c.user_id
         WHERE p.user_id = ? ORDER BY CASE c.status WHEN 'pending' THEN 0 ELSE 1 END, c.created_at DESC, c.id DESC",
        [$uid]
    );
} else {
    $rows = q_all(
        "SELECT c.*, p.title AS post_title, p.id AS post_id, p.image AS post_image,
                u.full_name AS who
         FROM claims c JOIN posts p ON p.id = c.post_id JOIN users u ON u.id = p.user_id
         WHERE c.user_id = ? ORDER BY c.created_at DESC, c.id DESC",
        [$uid]
    );
}

function claim_pill(string $s): string
{
    return ['pending' => '<span class="pill pill--warn">Đang chờ</span>', 'accepted' => '<span class="pill pill--ok">Đã chấp nhận</span>',
            'rejected' => '<span class="pill pill--mute">Đã từ chối</span>'][$s] ?? '';
}
function thumb(?string $img): string
{
    return '<span class="row-card__img">' . ($img ? '<img src="' . e(img_url($img)) . '" alt="" loading="lazy">' : icon('image')) . '</span>';
}

$title = 'Đồ dùng của tôi';
$active = 'mine';
require __DIR__ . '/../includes/header.php';
?>
<main class="wrap">
    <h1 class="page-title">Đồ dùng của tôi</h1>
    <p class="page-sub">Quản lý tin đã đăng và các yêu cầu nhận lại đồ.</p>
    <?= render_flashes() ?>

    <nav class="tabs" aria-label="Bộ lọc">
        <?php foreach ($tabs as $k => $label): ?>
            <a class="<?= $tab === $k ? 'is-active' : '' ?>" href="?tab=<?= e($k) ?>"><?= e($label) ?><?php if (!empty($counts[$k])): ?><span class="count"><?= (int) $counts[$k] ?></span><?php endif; ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$rows): ?>
        <div class="empty"><?= icon('list') ?><strong>Chưa có mục nào</strong>
            <?php if (in_array($tab, ['dang-mo', 'da-tra', 'da-dong'], true)): ?><a href="<?= e(url('user/post.php')) ?>">Đăng tin mới</a><?php else: ?>Các yêu cầu sẽ hiện ở đây.<?php endif; ?>
        </div>
    <?php elseif (in_array($tab, ['dang-mo', 'da-tra', 'da-dong'], true)): ?>
        <div class="rows">
            <?php foreach ($rows as $p): ?>
                <article class="row-card">
                    <?= thumb($p['image']) ?>
                    <div>
                        <a class="row-card__title" href="<?= e(url('user/detail.php?id=' . (int) $p['id'])) ?>"><?= e($p['title']) ?></a>
                        <div class="row-card__meta">
                            <span class="pill <?= $p['type'] === 'lost' ? 'pill--bad' : 'pill--ok' ?>"><?= $p['type'] === 'lost' ? 'Mất đồ' : 'Nhặt được' ?></span>
                            <span><?= e($p['location_name']) ?></span><span><?= e(time_ago($p['created_at'])) ?></span>
                            <?php if ($p['visibility'] !== 'visible'): ?><span class="pill pill--warn">Đang bị ẩn</span><?php endif; ?>
                            <?php if ((int) $p['pending_claims'] > 0): ?><a href="?tab=nhan"><span class="pill pill--warn"><?= (int) $p['pending_claims'] ?> yêu cầu chờ</span></a><?php endif; ?>
                        </div>
                    </div>
                    <div class="row-card__act">
                        <?php if ($p['status'] === 'open'): ?>
                            <form class="inline-form" method="post" action="?tab=<?= e($tab) ?>">
                                <?= csrf_field() ?><input type="hidden" name="post_id" value="<?= (int) $p['id'] ?>">
                                <button class="btn btn--ok btn--sm" name="action" value="returned" type="submit"><?= $p['type'] === 'lost' ? 'Đã tìm thấy' : 'Đã trao trả' ?></button>
                                <button class="btn btn--ghost btn--sm" name="action" value="closed" type="submit">Đóng tin</button>
                            </form>
                        <?php endif; ?>
                        <form class="inline-form" method="post" action="?tab=<?= e($tab) ?>" data-confirm="Xóa hẳn tin này? Không thể khôi phục.">
                            <?= csrf_field() ?><input type="hidden" name="post_id" value="<?= (int) $p['id'] ?>">
                            <button class="btn btn--danger-ghost btn--sm" name="action" value="delete" type="submit"><?= icon('trash') ?>Xóa</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else: $received = $tab === 'nhan'; ?>
        <div class="rows">
            <?php foreach ($rows as $c): ?>
                <article class="row-card">
                    <?= thumb($c['post_image']) ?>
                    <div>
                        <a class="row-card__title" href="<?= e(url('user/detail.php?id=' . (int) $c['post_id'])) ?>"><?= e($c['post_title']) ?></a>
                        <div class="row-card__meta">
                            <span><?= $received ? 'Từ' : 'Chủ tin' ?>: <strong><?= e($c['who']) ?></strong></span>
                            <span><?= e(time_ago($c['created_at'])) ?></span><?= claim_pill($c['status']) ?>
                        </div>
                        <?php if ($received): ?><p class="row-card__msg"><?= e($c['message']) ?></p>
                            <?php $imgs = q_all('SELECT image FROM claim_images WHERE claim_id = ? ORDER BY id', [$c['id']]); if ($imgs): ?>
                                <div class="claim-photos"><?php foreach ($imgs as $im): ?><a href="<?= e(img_url($im['image'])) ?>" target="_blank" rel="noopener"><img src="<?= e(img_url($im['image'])) ?>" alt="Ảnh kèm yêu cầu" loading="lazy"></a><?php endforeach; ?></div>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php if ($c['status'] === 'accepted'): ?>
                            <p class="row-card__msg"><?= icon('phone') ?> Liên hệ: <?= e($received ? $c['contact'] : ($c['owner_contact'] ?: 'Chủ tin chưa để lại cách liên hệ')) ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="row-card__act">
                        <?php if ($received && $c['status'] === 'pending' && $c['post_status'] === 'open'): ?>
                            <form class="inline-form" method="post" action="?tab=nhan">
                                <?= csrf_field() ?><input type="hidden" name="claim_id" value="<?= (int) $c['id'] ?>">
                                <span class="group__hint" style="flex:1 1 100%;text-align:right">Ghi chính xác cách liên hệ của bạn (SĐT, Zalo hoặc link Facebook) và gợi ý nơi/giờ trao đồ.</span>
                                <input class="input input--sm" name="owner_contact" type="text" maxlength="200" value="<?= e((string) $user['phone']) ?>"
                                       placeholder="Cách liên hệ + nơi/giờ trao đồ" aria-label="Cách liên hệ của bạn" title="Nhập chính xác để người kia liên hệ được với bạn (SĐT, Zalo hoặc link Facebook)">
                                <button class="btn btn--ok btn--sm" name="action" value="accept" type="submit">Chấp nhận</button>
                                <button class="btn btn--danger-ghost btn--sm" name="action" value="reject" type="submit">Từ chối</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
