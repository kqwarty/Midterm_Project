<?php
declare(strict_types=1);

$initialView = (string)($_GET['initial_view'] ?? 'dashboard');
require __DIR__ . '/AdminDashboard.php';
?>
<script>
document.addEventListener("DOMContentLoaded", function () {
    var button = document.querySelector('[data-view="<?= htmlspecialchars($initialView, ENT_QUOTES, 'UTF-8') ?>"]');
    if (button) button.click();
});
</script>
