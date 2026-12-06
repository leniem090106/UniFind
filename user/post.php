<?php
/** UniFind - user/post.php: đăng tin mất đồ / nhặt được đồ. */
declare(strict_types=1);
require __DIR__ . '/../includes/init.php';

$user = require_login();

$categories = q_all('SELECT id, name FROM categories ORDER BY id');
$locations = q_all('SELECT id, name FROM locations ORDER BY id');

$form = [
    'type' => in_array(get_str('loai', 10), ['lost', 'found'], true) ? get_str('loai', 10) : 'lost',
    'title' => '', 'category_id' => 0, 'location_id' => 0, 'event_date' => date('Y-m-d'), 'description' => '',
];
$errors = [];

if (is_post()) {
    csrf_check();
    $form = [
        'type'        => post_str('type', 10),
        'title'       => post_str('title', 120),
        'category_id' => (int) post_str('category_id', 10),
        'location_id' => (int) post_str('location_id', 10),
        'event_date'  => post_str('event_date', 10),
        'description' => post_str('description', 2000),
    ];

    if (!in_array($form['type'], ['lost', 'found'], true)) { $errors['type'] = 'Vui lòng chọn loại tin.'; }
    if (mb_strlen($form['title']) < 3) { $errors['title'] = 'Tiêu đề cần ít nhất 3 ký tự.'; }
    if (!in_array($form['category_id'], array_map('intval', array_column($categories, 'id')), true)) { $errors['category_id'] = 'Vui lòng chọn danh mục.'; }
    if (!in_array($form['location_id'], array_map('intval', array_column($locations, 'id')), true)) { $errors['location_id'] = 'Vui lòng chọn địa điểm.'; }
    $d = DateTime::createFromFormat('Y-m-d', $form['event_date']);
    if (!$d || $d->format('Y-m-d') !== $form['event_date'] || $form['event_date'] > date('Y-m-d')) { $errors['event_date'] = 'Ngày không hợp lệ (không được ở tương lai).'; }
    if (mb_strlen($form['description']) < 10) { $errors['description'] = 'Hãy mô tả chi tiết hơn (ít nhất 10 ký tự).'; }

    $image = null;
    if (!$errors) {
        [$image, $upErr] = save_upload($_FILES['image'] ?? []);
        if ($upErr) { $errors['image'] = $upErr; }
    }

    if (!$errors) {
        q('INSERT INTO posts (user_id, type, title, category_id, location_id, event_date, description, image, status, visibility, created_at)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$user['id'], $form['type'], $form['title'], $form['category_id'], $form['location_id'], $form['event_date'], $form['description'], $image, 'open', 'visible', date('Y-m-d H:i:s')]);
        $newId = (int) db()->lastInsertId();
        flash('success', 'Đã đăng tin thành công!');
        redirect('user/detail.php?id=' . $newId);
    }
}

function opts(array $rows, int $sel): string
{
    $h = '<option value="">-- Chọn --</option>';
    foreach ($rows as $r) { $h .= '<option value="' . (int) $r['id'] . '"' . ((int) $r['id'] === $sel ? ' selected' : '') . '>' . e($r['name']) . '</option>'; }
    return $h;
}
function err(array $errors, string $k): string
{
    return isset($errors[$k]) ? '<p class="field-error" role="alert">' . e($errors[$k]) . '</p>' : '';
}

$title = 'Đăng tin';
$active = 'post';
require __DIR__ . '/../includes/header.php';
?>
<main class="wrap wrap--narrow">
    <h1 class="page-title">Đăng tin</h1>
    <p class="page-sub">Điền thông tin càng rõ càng dễ tìm được đồ. Không đăng thông tin cá nhân nhạy cảm (số thẻ, CCCD...).</p>

    <form class="panel" method="post" action="post.php" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="MAX_FILE_SIZE" value="<?= (int) cfg('max_upload_mb', 3) * 1048576 ?>">

        <div class="group">
            <span class="group__label">Loại tin</span>
            <div class="type-pick">
                <label><input type="radio" name="type" value="lost"<?= $form['type'] === 'lost' ? ' checked' : '' ?>><span><?= icon('lost') ?>Tôi bị mất đồ</span></label>
                <label><input type="radio" name="type" value="found"<?= $form['type'] === 'found' ? ' checked' : '' ?>><span><?= icon('found') ?>Tôi nhặt được đồ</span></label>
            </div>
            <?= err($errors, 'type') ?>
        </div>

        <div class="group">
            <label class="group__label" for="title">Tiêu đề</label>
            <input class="input<?= isset($errors['title']) ? ' is-invalid' : '' ?>" id="title" name="title" value="<?= e($form['title']) ?>" maxlength="120" placeholder="Ví dụ: Balo đen, Ví da màu nâu..." required>
            <?= err($errors, 'title') ?>
        </div>

        <div class="form-grid">
            <div class="group">
                <label class="group__label" for="category_id">Danh mục</label>
                <select class="select<?= isset($errors['category_id']) ? ' is-invalid' : '' ?>" id="category_id" name="category_id"><?= opts($categories, (int) $form['category_id']) ?></select>
                <?= err($errors, 'category_id') ?>
            </div>
            <div class="group">
                <label class="group__label" for="location_id">Địa điểm</label>
                <select class="select<?= isset($errors['location_id']) ? ' is-invalid' : '' ?>" id="location_id" name="location_id"><?= opts($locations, (int) $form['location_id']) ?></select>
                <?= err($errors, 'location_id') ?>
            </div>
            <div class="group">
                <label class="group__label" for="event_date">Ngày mất / ngày nhặt</label>
                <input class="input<?= isset($errors['event_date']) ? ' is-invalid' : '' ?>" id="event_date" name="event_date" type="date" value="<?= e($form['event_date']) ?>" max="<?= date('Y-m-d') ?>">
                <?= err($errors, 'event_date') ?>
            </div>
            <div class="group">
                <label class="group__label" for="image">Ảnh (không bắt buộc)</label>
                <input class="input<?= isset($errors['image']) ? ' is-invalid' : '' ?>" id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp">
                <?= err($errors, 'image') ?>
                <p class="group__hint">JPG, PNG hoặc WEBP, tối đa <?= (int) cfg('max_upload_mb', 3) ?>MB.</p>
            </div>
        </div>

        <div class="group">
            <label class="group__label" for="description">Mô tả chi tiết</label>
            <textarea class="textarea<?= isset($errors['description']) ? ' is-invalid' : '' ?>" id="description" name="description" maxlength="2000" placeholder="Màu sắc, hãng, đặc điểm nhận dạng, hoàn cảnh mất/nhặt..." required><?= e($form['description']) ?></textarea>
            <?= err($errors, 'description') ?>
            <p class="group__hint">Không nên nêu hết đặc điểm riêng của món đồ (giữ lại vài chi tiết để xác nhận chủ thật).</p>
        </div>

        <div class="form__actions"><button class="btn btn--primary" type="submit">Đăng tin</button></div>
    </form>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
