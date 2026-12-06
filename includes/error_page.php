<?php
/** Trang lỗi chung (biến $title, $message do abort() đặt). */
$styles = ['login'];
require __DIR__ . '/header_plain.php';
?>
<main class="welcome">
    <div class="auth-card welcome__card">
        <p class="error-code"><?= (int) http_response_code() ?></p>
        <h1 class="auth-card__title"><?= e($message) ?></h1>
        <a class="btn btn--primary" href="<?= e(url('index.php')) ?>">Về trang chủ</a>
    </div>
</main>
</body>
</html>
