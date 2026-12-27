<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/functions.php';
?>
</main>
<footer class="site-footer">
    <strong><?= e(APP_NAME) ?></strong>
    <span>Freshly brewed, always.</span>
</footer>
<script src="<?= e(APP_ASSETS_URL . '/js/main.js') ?>" defer></script>
<script src="<?= e(APP_BASE_URL . '/asset/image/js/interactions.js') ?>" defer></script>
</body>
</html>
