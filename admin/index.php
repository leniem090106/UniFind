<?php
/** UniFind - admin/index.php: tổng quan hệ thống. Chỉ quản trị viên truy cập được (người khác nhận 404). */
declare(strict_types=1);
require __DIR__ . '/../includes/init.php';

$user = require_admin();

$stat = [
    'users'    => (int) q_val("SELECT COUNT(*) FROM users WHERE role = 'student'"),
    'open'     => (int) q_val("SELECT COUNT(*) FROM posts WHERE status = 'open'"),
    'returned' => (int) q_val("SELECT COUNT(*) FROM posts WHERE status = 'returned'"),
    'reports'  => (int) q_val("SELECT COUNT(*) FROM reports WHERE status = 'pending'"),
];

// Số tin đăng 7 ngày gần nhất (mất đồ / nhặt được)
$days = [];
for ($i = 6; $i >= 0; $i--) {
    $days[date('Y-m-d', strtotime("-$i day"))] = ['lost' => 0, 'found' => 0];
}
$rows = q_all('SELECT DATE(created_at) AS d, type, COUNT(*) AS n FROM posts WHERE created_at >= ? GROUP BY DATE(created_at), type', [array_key_first($days) . ' 00:00:00']);
foreach ($rows as $r) {
    if (isset($days[$r['d']])) { $days[$r['d']][$r['type']] = (int) $r['n']; }
}
$maxVal = max(1, ...array_values(array_map(static fn ($d) => max($d["lost"], $d["found"]), $days)));

$recent = q_all(
    "SELECT p.id, p.title, p.type, p.status, p.visibility, p.created_at, u.full_name
     FROM posts p JOIN users u ON u.id = p.user_id ORDER BY p.created_at DESC, p.id DESC LIMIT 6"
);

$title = 'Tổng quan quản trị';
$active = 'index';
require __DIR__ . '/../includes/admin_header.php';

// Biểu đồ cột bằng SVG (vẽ bằng thuộc tính, không dùng style nội dòng)
$W = 620; $H = 240; $padL = 34; $padB = 30; $padT = 14; $chartH = $H - $padB - $padT;
$groupW = ($W - $padL) / count($days); $barW = 20;
?>
<h1 class="page-title">Tổng quan</h1>
<p class="page-sub">Tình hình hoạt động của UniFind.</p>

<div class="kpis">
    <div class="kpi"><span class="kpi__icon"><?= icon('users') ?></span><div><strong><?= $stat['users'] ?></strong><span>Sinh viên</span></div></div>
    <div class="kpi"><span class="kpi__icon"><?= icon('list') ?></span><div><strong><?= $stat['open'] ?></strong><span>Tin đang mở</span></div></div>
    <div class="kpi kpi--ok"><span class="kpi__icon"><?= icon('check') ?></span><div><strong><?= $stat['returned'] ?></strong><span>Đã trao trả</span></div></div>
    <div class="kpi kpi--warn"><span class="kpi__icon"><?= icon('flag') ?></span><div><strong><?= $stat['reports'] ?></strong><span>Báo cáo chờ xử lý</span></div></div>
</div>

<div class="admin-grid">
    <section class="panel">
        <h2 class="panel__title">Tin đăng 7 ngày qua</h2>
        <svg class="chart" viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="Biểu đồ số tin đăng 7 ngày gần nhất">
            <?php foreach ([0, 0.5, 1] as $g): $y = $padT + $chartH * (1 - $g); ?>
                <line class="chart__grid" x1="<?= $padL ?>" x2="<?= $W ?>" y1="<?= $y ?>" y2="<?= $y ?>"/>
                <text class="chart__tick" x="<?= $padL - 6 ?>" y="<?= $y + 4 ?>" text-anchor="end"><?= (int) round($maxVal * $g) ?></text>
            <?php endforeach; ?>
            <?php $i = 0; foreach ($days as $d => $v): $gx = $padL + $i * $groupW + ($groupW - 2 * $barW - 4) / 2; ?>
                <?php foreach (['lost' => 0, 'found' => $barW + 4] as $type => $off): $h = $chartH * $v[$type] / $maxVal; ?>
                    <rect class="chart__bar chart__bar--<?= $type ?>" x="<?= round($gx + $off, 1) ?>" y="<?= round($padT + $chartH - $h, 1) ?>" width="<?= $barW ?>" height="<?= round($h, 1) ?>" rx="3"><title><?= $type === 'lost' ? 'Mất đồ' : 'Nhặt được' ?>: <?= $v[$type] ?></title></rect>
                <?php endforeach; ?>
                <text class="chart__tick" x="<?= round($padL + $i * $groupW + $groupW / 2, 1) ?>" y="<?= $H - 8 ?>" text-anchor="middle"><?= e(date('d/m', strtotime($d))) ?></text>
            <?php $i++; endforeach; ?>
        </svg>
        <p class="legend"><span class="legend__dot legend__dot--lost"></span>Mất đồ <span class="legend__dot legend__dot--found"></span>Nhặt được</p>
    </section>

    <section class="panel panel--flat">
        <h2 class="panel__title panel__title--pad">Tin mới nhất</h2>
        <table class="table table--plain">
            <tbody>
            <?php foreach ($recent as $p): ?>
                <tr>
                    <td><a href="<?= e(url('user/detail.php?id=' . (int) $p['id'])) ?>"><?= e($p['title']) ?></a><br><small><?= e($p['full_name']) ?> · <?= e(time_ago($p['created_at'])) ?></small></td>
                    <td class="t-right"><span class="pill <?= $p['type'] === 'lost' ? 'pill--bad' : 'pill--ok' ?>"><?= $p['type'] === 'lost' ? 'Mất đồ' : 'Nhặt được' ?></span></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$recent): ?><tr><td>Chưa có tin nào.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </section>
</div>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
