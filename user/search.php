<?php
/** UniFind - user/search.php: Tìm đồ (lọc theo từ khóa, loại, danh mục, địa điểm, thời gian). */
declare(strict_types=1);
require __DIR__ . '/../includes/init.php';

$user = require_login();

$f = [
    'q'        => get_str('q'),
    'type'     => get_str('type', 10),
    'category' => (int) get_str('category', 10),
    'location' => (int) get_str('location', 10),
    'days'     => (int) get_str('days', 4),
    'all'      => get_str('all', 1) === '1',   // hiện cả tin đã trao trả/đã đóng
];
$page = max(1, (int) get_str('page', 6));
$per = (int) cfg('per_page', 12);

$where = ["p.visibility = 'visible'"];
$args = [];
if (!$f['all'])                                { $where[] = "p.status = 'open'"; }
if (in_array($f['type'], ['lost', 'found'], true)) { $where[] = 'p.type = ?';        $args[] = $f['type']; }
if ($f['category'] > 0)                        { $where[] = 'p.category_id = ?';     $args[] = $f['category']; }
if ($f['location'] > 0)                        { $where[] = 'p.location_id = ?';     $args[] = $f['location']; }
if ($f['days'] > 0)                            { $where[] = 'p.created_at >= ?';     $args[] = date('Y-m-d H:i:s', time() - $f['days'] * 86400); }
if ($f['q'] !== '') {
    // Thoát ký tự đặc biệt của LIKE (% và _) để người dùng không tự tạo mẫu tìm kiếm
    $like = '%' . addcslashes($f['q'], '%_\\') . '%';
    $where[] = "(p.title LIKE ? OR p.description LIKE ? OR l.name LIKE ? OR c.name LIKE ?)";
    array_push($args, $like, $like, $like, $like);
}
$w = implode(' AND ', $where);
$from = 'FROM posts p JOIN locations l ON l.id = p.location_id JOIN categories c ON c.id = p.category_id';

$total = (int) q_val("SELECT COUNT(*) $from WHERE $w", $args);
$off = ($page - 1) * $per;
$posts = q_all("SELECT p.*, l.name AS location_name $from WHERE $w ORDER BY p.created_at DESC, p.id DESC LIMIT $per OFFSET $off", $args);

$categories = q_all('SELECT id, name FROM categories ORDER BY id');
$locations = q_all('SELECT id, name FROM locations ORDER BY id');

$qs = http_build_query(array_filter(['q' => $f['q'], 'type' => $f['type'], 'category' => $f['category'] ?: '', 'location' => $f['location'] ?: '', 'days' => $f['days'] ?: '', 'all' => $f['all'] ? '1' : ''], static fn ($v) => $v !== ''));

$title = 'Tìm đồ';
$active = 'search';
require __DIR__ . '/../includes/header.php';
?>
<main class="wrap">
    <h1 class="page-title">Tìm đồ</h1>
    <p class="page-sub">Lọc theo loại tin, địa điểm và thời gian để tìm đồ nhanh hơn.</p>

    <form class="filters" method="get" action="search.php" role="search">
        <input class="input" type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Tìm đồ vật, địa điểm..." maxlength="100" aria-label="Từ khóa">
        <select class="select" name="type" aria-label="Loại tin">
            <option value="">Tất cả loại</option>
            <option value="lost"<?= $f['type'] === 'lost' ? ' selected' : '' ?>>Mất đồ</option>
            <option value="found"<?= $f['type'] === 'found' ? ' selected' : '' ?>>Nhặt được</option>
        </select>
        <select class="select" name="category" aria-label="Danh mục">
            <option value="">Mọi danh mục</option>
            <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $f['category'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
        <select class="select" name="location" aria-label="Địa điểm">
            <option value="">Toàn trường</option>
            <?php foreach ($locations as $l): ?><option value="<?= (int) $l['id'] ?>"<?= $f['location'] === (int) $l['id'] ? ' selected' : '' ?>><?= e($l['name']) ?></option><?php endforeach; ?>
        </select>
        <select class="select" name="days" aria-label="Thời gian">
            <option value="">Mọi lúc</option>
            <?php foreach ([1 => '24 giờ qua', 7 => '7 ngày qua', 30 => '30 ngày qua'] as $d => $lb): ?><option value="<?= $d ?>"<?= $f['days'] === $d ? ' selected' : '' ?>><?= e($lb) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn--primary" type="submit"><?= icon('search') ?>Tìm</button>
    </form>

    <p class="result-info">
        Tìm thấy <strong><?= $total ?></strong> tin
        · <a href="?<?= e(($qs ? preg_replace('/&?all=1/', '', $qs) . '&' : '') . ($f['all'] ? '' : 'all=1')) ?>"><?= $f['all'] ? 'Chỉ hiện tin còn mở' : 'Hiện cả tin đã trao trả / đã đóng' ?></a>
    </p>

    <?php if (!$posts): ?>
        <div class="empty"><?= icon('search') ?><strong>Không tìm thấy tin phù hợp</strong>Thử bỏ bớt bộ lọc, hoặc <a href="<?= e(url('user/post.php')) ?>">đăng tin mới</a>.</div>
    <?php else: ?>
        <ul class="cards">
            <?php foreach ($posts as $p) { echo post_card($p); } ?>
        </ul>
        <?= pagination($total, $page, $per, $qs) ?>
    <?php endif; ?>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
