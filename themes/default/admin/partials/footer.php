<?php

declare(strict_types=1);

?>

<footer class="p-4 text-center text-xs text-dark-muted border-t border-dark-border bg-dark-surface">
    <p class="m-0">&copy; <?= date('Y') ?> <?= htmlspecialchars(__('admin.footer.version'), ENT_QUOTES, 'UTF-8') ?>. <?= htmlspecialchars(__('admin.footer.copyright'), ENT_QUOTES, 'UTF-8') ?></p>
</footer>
