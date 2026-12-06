<?php
/** UniFind - user/index.php: trang chủ sau khi đăng nhập. */
declare(strict_types=1);
require __DIR__ . '/../includes/init.php';

$user = require_login();

$locations = q_all('SELECT id, name FROM locations ORDER BY id');
$recent = q_all(
    "SELECT p.*, l.name AS location_name FROM posts p
     JOIN locations l ON l.id = p.location_id
     WHERE p.visibility = 'visible' AND p.status = 'open'
     ORDER BY p.created_at DESC, p.id DESC LIMIT 8"
);

$title = 'Trang chủ';
$styles = ['trang-chu'];
$active = 'home';
$bodyClass = 'page-home';
require __DIR__ . '/../includes/header.php';
?>
<section class="hero">
    <div class="hero__inner">
        <h1 class="hero__title">Xin chào, <?= e($user['full_name']) ?>! <span aria-hidden="true">👋</span></h1>
        <p class="hero__sub">Cùng UniFind tìm lại đồ thất lạc và những đồ vật quan trọng nhé!</p>

        <form class="search" method="get" action="<?= e(url('user/search.php')) ?>" role="search">
            <input class="search__q" type="search" name="q" placeholder="Tìm kiếm đồ vật, địa điểm..." maxlength="100" aria-label="Từ khóa">
            <select class="search__sel" name="type" aria-label="Loại tin">
                <option value="">Tất cả loại</option>
                <option value="lost">Mất đồ</option>
                <option value="found">Nhặt được</option>
            </select>
            <select class="search__sel" name="location" aria-label="Địa điểm">
                <option value="">Toàn trường</option>
                <?php foreach ($locations as $l): ?><option value="<?= (int) $l['id'] ?>"><?= e($l['name']) ?></option><?php endforeach; ?>
            </select>
            <select class="search__sel" name="days" aria-label="Thời gian">
                <option value="">Thời gian</option>
                <option value="1">24 giờ qua</option>
                <option value="7">7 ngày qua</option>
                <option value="30">30 ngày qua</option>
            </select>
            <button class="search__btn" type="submit" aria-label="Tìm kiếm"><?= icon('search') ?></button>
        </form>

        <img class="hero__art" src="<?= e(asset('img/hero-art.png')) ?>" alt="" width="238" height="278">
    </div>
</section>

<main class="container">
    <?= render_flashes() ?>
    <div class="actions">
        <a class="btn btn--primary btn--wide" href="<?= e(url('user/post.php?loai=lost')) ?>"><?= icon('lost') ?>Tôi bị mất đồ</a>
        <a class="btn btn--outline btn--wide" href="<?= e(url('user/post.php?loai=found')) ?>"><?= icon('found') ?>Tôi nhặt được đồ</a>
    </div>

    <div class="section-head">
        <h2 class="section-head__title">Đồ thất lạc gần đây</h2>
        <a class="section-head__more" href="<?= e(url('user/search.php')) ?>">Xem tất cả <?= icon('arrow') ?></a>
    </div>

    <?php if (!$recent): ?>
        <div class="empty"><?= icon('search') ?><strong>Chưa có tin nào</strong>Hãy là người đầu tiên đăng tin.</div>
    <?php else: ?>
        <ul class="cards">
            <?php foreach ($recent as $p) { echo post_card($p); } ?>
        </ul>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
