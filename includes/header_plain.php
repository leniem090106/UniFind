<?php
/**
 * UniFind - header_plain.php: phần <head> + mở <body> (không có thanh menu), dùng cho trang đăng nhập/đăng ký/lỗi.
 * Trang cần đặt trước: $title, $styles (mảng tên file css riêng), $bodyClass (tuỳ chọn).
 */
$title = $title ?? 'UniFind';
$styles = $styles ?? [];
$bodyClass = $bodyClass ?? '';
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?> · UniFind</title>
    <link rel="icon" type="image/png" href="<?= e(asset('img/favicon.png')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="<?= e(asset('css/style_chung.css')) ?>">
<?php foreach ($styles as $css): ?>
    <link rel="stylesheet" href="<?= e(asset('css/' . $css . '.css')) ?>">
<?php endforeach; ?>
</head>
<body class="<?= e($bodyClass) ?>">
<?php require __DIR__ . '/icons.php'; ?>
