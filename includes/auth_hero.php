<?php /** UniFind - auth_hero.php: cột trái giới thiệu, dùng chung cho trang đăng nhập và đăng ký. */ ?>
<section class="auth-hero" aria-labelledby="hero-title">
    <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="UniFind - Trang chủ">
        <?= icon('cap', 'brand__icon') ?>
        <span class="brand__name">UniFind</span>
    </a>

    <h1 id="hero-title" class="hero-title">Tìm lại điều đã mất<br>cùng <span class="text-accent">UniFind</span></h1>
    <p class="hero-sub">Kết nối sinh viên trong trường,<br>giúp đồ thất lạc một cách nhanh chóng<br>và an toàn.</p>

    <img class="hero-photo" src="<?= e(asset('img/campus.jpg')) ?>" alt="Khuôn viên trường đại học" width="709" height="360">

    <ul class="feature-list">
        <li class="feature"><span class="feature__icon"><?= icon('search') ?></span><span class="feature__text">Tìm kiếm nhanh<br>chóng</span></li>
        <li class="feature"><span class="feature__icon"><?= icon('shield') ?></span><span class="feature__text">An toàn &amp;<br>đáng tin cậy</span></li>
        <li class="feature"><span class="feature__icon"><?= icon('users') ?></span><span class="feature__text">Cộng đồng<br>kết nối</span></li>
    </ul>
</section>
