<?php
/** UniFind - footer.php: cuối trang. Trang có thể đặt trước $scripts (mảng tên file js trong assets/js). */
foreach (($scripts ?? []) as $js): ?>
<script src="<?= e(asset('js/' . $js . '.js')) ?>" defer></script>
<?php endforeach; ?>
</body>
</html>
