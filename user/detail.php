<?php
/** UniFind - user/detail.php: chi tiết một tin, gửi yêu cầu nhận lại đồ, báo cáo tin vi phạm. */
declare(strict_types=1);
require __DIR__ . '/../includes/init.php';

$user = require_login();
$id = (int) get_str('id', 10);

$post = q_one(
    'SELECT p.*, c.name AS category_name, l.name AS location_name, u.full_name AS owner_name
     FROM posts p JOIN categories c ON c.id = p.category_id JOIN locations l ON l.id = p.location_id JOIN users u ON u.id = p.user_id
     WHERE p.id = ?', [$id]
);
$isOwner = $post && (int) $post['user_id'] === (int) $user['id'];
$isAdmin = $user['role'] === 'admin';
// Tin bị ẩn chỉ chủ tin và quản trị xem được; tin không tồn tại cũng trả 404 giống nhau
if ($post === null || ($post['visibility'] !== 'visible' && !$isOwner && !$isAdmin)) {
    abort(404);
}

$myClaim = q_one("SELECT * FROM claims WHERE post_id = ? AND user_id = ? ORDER BY id DESC", [$id, $user['id']]);
$hasPendingReport = (int) q_val("SELECT COUNT(*) FROM reports WHERE post_id = ? AND user_id = ? AND status = 'pending'", [$id, $user['id']]) > 0;
$errors = [];

if (is_post() && !$isOwner) {
    csrf_check();
    $action = post_str('action', 20);

    if ($action === 'claim') {
        $msg = post_str('message', 1000);
        $contact = post_str('contact', 200);
        if ($post['status'] !== 'open') {
            $errors['claim'] = 'Tin này đã đóng, không thể gửi yêu cầu.';
        } elseif ($myClaim && in_array($myClaim['status'], ['pending', 'accepted'], true)) {
            $errors['claim'] = 'Bạn đã gửi yêu cầu cho tin này rồi.';
        } elseif (mb_strlen($msg) < 10) {
            $errors['claim'] = 'Hãy mô tả vài đặc điểm để chủ tin xác nhận (ít nhất 10 ký tự).';
        } elseif (mb_strlen($contact) < 5) {
            $errors['contact'] = 'Hãy ghi cách liên hệ chính xác (số điện thoại, Zalo hoặc link Facebook), ít nhất 5 ký tự.';
        } else {
            [$photos, $upErr] = save_uploads($_FILES['photos'] ?? [], 3);
            if ($upErr) { $errors['photos'] = $upErr; }
        }
        if (!$errors) {
            q('INSERT INTO claims (post_id, user_id, message, contact, status, created_at) VALUES (?, ?, ?, ?, ?, ?)', [$id, $user['id'], $msg, $contact, 'pending', date('Y-m-d H:i:s')]);
            $claimId = (int) db()->lastInsertId();
            foreach ($photos as $ph) { q('INSERT INTO claim_images (claim_id, image) VALUES (?, ?)', [$claimId, $ph]); }
            flash('success', 'Đã gửi yêu cầu. Chủ tin sẽ xem và phản hồi bạn.');
            redirect('user/detail.php?id=' . $id);
        }
    } elseif ($action === 'report') {
        $reason = post_str('reason', 60);
        $detail = post_str('detail', 1000);
        if (!in_array($reason, ['Lừa đảo', 'Nội dung không phù hợp', 'Thông tin sai sự thật', 'Spam', 'Khác'], true)) {
            $errors['report'] = 'Vui lòng chọn lý do báo cáo.';
        } elseif (mb_strlen($detail) < 10) {
            $errors['report'] = 'Hãy mô tả chi tiết (ít nhất 10 ký tự).';
        } elseif ($hasPendingReport) {
            $errors['report'] = 'Bạn đã báo cáo tin này, quản trị viên đang xem xét.';
        } else {
            q('INSERT INTO reports (post_id, user_id, reason, detail, status, created_at) VALUES (?, ?, ?, ?, ?, ?)', [$id, $user['id'], $reason, $detail, 'pending', date('Y-m-d H:i:s')]);
            flash('success', 'Cảm ơn bạn, báo cáo đã được gửi tới quản trị viên.');
            redirect('user/detail.php?id=' . $id);
        }
    }
}

$lost = $post['type'] === 'lost';
$canClaim = !$isOwner && $post['status'] === 'open' && !($myClaim && in_array($myClaim['status'], ['pending', 'accepted'], true));

$title = $post['title'];
$styles = [];
require __DIR__ . '/../includes/header.php';
?>
<main class="wrap">
    <a class="back-link" href="<?= e(url('user/search.php')) ?>"><?= icon('back') ?>Quay lại danh sách</a>
    <?= render_flashes() ?>
    <?php if ($post['visibility'] !== 'visible'): ?>
        <div class="alert alert--warning" role="status"><?= icon('alert') ?><span>Tin này đang bị ẩn bởi quản trị viên, người khác không nhìn thấy.</span></div>
    <?php endif; ?>

    <div class="detail">
        <div class="detail__photo">
            <?php if ($post['image']): ?>
                <img src="<?= e(img_url($post['image'])) ?>" alt="<?= e($post['title']) ?>">
            <?php else: ?>
                <span class="item__ph"><?= icon('image') ?></span>
            <?php endif; ?>
        </div>

        <div class="detail__side">
            <div>
                <div class="detail__head">
                    <span class="pill <?= $lost ? 'pill--bad' : 'pill--ok' ?>"><?= $lost ? 'Mất đồ' : 'Nhặt được' ?></span>
                    <?php if ($post['status'] === 'returned'): ?><span class="pill pill--mute">Đã trao trả</span>
                    <?php elseif ($post['status'] === 'closed'): ?><span class="pill pill--mute">Đã đóng</span><?php endif; ?>
                </div>
                <h1 class="detail__title"><?= e($post['title']) ?></h1>
                <div class="detail__meta">
                    <div><?= icon('list') ?>Danh mục: <strong><?= e($post['category_name']) ?></strong></div>
                    <div><?= icon('pin') ?><?= $lost ? 'Mất tại' : 'Nhặt tại' ?>: <strong><?= e($post['location_name']) ?></strong></div>
                    <div><?= icon('clock') ?><?= $lost ? 'Ngày mất' : 'Ngày nhặt' ?>: <strong><?= e(fmt_date($post['event_date'])) ?></strong> · đăng <?= e(time_ago($post['created_at'])) ?></div>
                    <div><?= icon('user') ?>Đăng bởi: <strong><?= e($post['owner_name']) ?></strong></div>
                </div>
                <p class="detail__desc"><?= e($post['description']) ?></p>
            </div>

            <?php if ($isOwner): ?>
                <div class="panel">
                    <p>Đây là tin của bạn.</p>
                    <a class="btn btn--primary" href="<?= e(url('user/my-items.php')) ?>">Quản lý trong "Đồ dùng của tôi"</a>
                </div>
            <?php else: ?>
                <?php if ($myClaim && $myClaim['status'] === 'accepted'): ?>
                    <div class="contact-box">
                        <strong>Chủ tin đã đồng ý! Hãy liên hệ để trao đổi:</strong>
                        <span><?= e($post['owner_name']) ?></span>
                        <span><?= icon('phone') ?> <?= e($myClaim['owner_contact'] ?: 'Chủ tin chưa để lại cách liên hệ') ?></span>
                    </div>
                <?php elseif ($myClaim && $myClaim['status'] === 'pending'): ?>
                    <div class="alert alert--info"><?= icon('clock') ?><span>Yêu cầu của bạn đang chờ chủ tin xác nhận.</span></div>
                <?php elseif ($myClaim && $myClaim['status'] === 'rejected' && $post['status'] === 'open'): ?>
                    <div class="alert alert--warning"><?= icon('alert') ?><span>Yêu cầu trước của bạn đã bị từ chối. Bạn có thể gửi lại với mô tả rõ hơn.</span></div>
                <?php endif; ?>

                <?php if ($canClaim): ?>
                    <form class="panel" method="post" action="detail.php?id=<?= $id ?>" enctype="multipart/form-data" novalidate>
                        <?= csrf_field() ?><input type="hidden" name="action" value="claim">
                        <h2 class="panel__title"><?= $lost ? 'Tôi đã thấy đồ này' : 'Đây là đồ của tôi' ?></h2>
                        <div class="group">
                            <label class="group__label" for="message"><?= $lost ? 'Bạn thấy ở đâu, hiện đang giữ không?' : 'Mô tả đặc điểm để chủ tin xác nhận' ?></label>
                            <textarea class="textarea<?= isset($errors['claim']) ? ' is-invalid' : '' ?>" id="message" name="message" maxlength="1000" required><?= e(post_str('message', 1000)) ?></textarea>
                            <?php if (isset($errors['claim'])): ?><p class="field-error" role="alert"><?= e($errors['claim']) ?></p><?php endif; ?>
                        </div>
                        <div class="group">
                            <label class="group__label" for="contact">Cách liên hệ của bạn</label>
                            <input class="input<?= isset($errors['contact']) ? ' is-invalid' : '' ?>" id="contact" name="contact" type="text" maxlength="200" required
                                   value="<?= e(post_str('contact', 200) ?: (string) $user['phone']) ?>" placeholder="Ví dụ: Zalo 0912345678, hoặc link facebook.com/ten-ban">
                            <?php if (isset($errors['contact'])): ?><p class="field-error" role="alert"><?= e($errors['contact']) ?></p><?php endif; ?>
                            <p class="group__hint">Hãy nhập chính xác để chủ tin liên hệ được với bạn (số điện thoại, Zalo hoặc link Facebook). Thông tin này chỉ được chia sẻ sau khi chủ tin chấp nhận.</p>
                        </div>
                        <div class="group">
                            <label class="group__label" for="photos"><?= $lost ? 'Ảnh món đồ bạn nhặt được' : 'Ảnh minh chứng' ?> (không bắt buộc, tối đa 3 ảnh)</label>
                            <input class="input<?= isset($errors['photos']) ? ' is-invalid' : '' ?>" id="photos" name="photos[]" type="file" multiple accept="image/jpeg,image/png,image/webp">
                            <?php if (isset($errors['photos'])): ?><p class="field-error" role="alert"><?= e($errors['photos']) ?></p><?php endif; ?>
                            <p class="group__hint">Nên chụp nhiều góc (mặt trước, mặt sau, chi tiết đặc trưng) để chủ tin dễ xác nhận. JPG, PNG hoặc WEBP, mỗi ảnh tối đa <?= (int) cfg('max_upload_mb', 3) ?>MB. Không chụp lộ thẻ sinh viên, CCCD hay thông tin cá nhân. Ảnh chỉ chủ tin xem được.</p>
                        </div>
                        <div class="form__actions"><button class="btn btn--primary" type="submit">Gửi yêu cầu</button></div>
                    </form>
                <?php endif; ?>

                <details class="fold"<?= isset($errors['report']) ? ' open' : '' ?>>
                    <summary><?= icon('flag') ?>Báo cáo tin này</summary>
                    <form class="panel" method="post" action="detail.php?id=<?= $id ?>" novalidate>
                        <?= csrf_field() ?><input type="hidden" name="action" value="report">
                        <div class="group">
                            <label class="group__label" for="reason">Lý do</label>
                            <select class="select" id="reason" name="reason">
                                <option value="">-- Chọn lý do --</option>
                                <?php foreach (['Lừa đảo', 'Nội dung không phù hợp', 'Thông tin sai sự thật', 'Spam', 'Khác'] as $r): ?>
                                    <option<?= post_str('reason', 60) === $r ? ' selected' : '' ?>><?= e($r) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="group">
                            <label class="group__label" for="detail">Mô tả chi tiết</label>
                            <textarea class="textarea" id="detail" name="detail" maxlength="1000"><?= e(post_str('detail', 1000)) ?></textarea>
                            <?php if (isset($errors['report'])): ?><p class="field-error" role="alert"><?= e($errors['report']) ?></p><?php endif; ?>
                        </div>
                        <div class="form__actions"><button class="btn btn--danger-ghost" type="submit">Gửi báo cáo</button></div>
                    </form>
                </details>
            <?php endif; ?>
        </div>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
