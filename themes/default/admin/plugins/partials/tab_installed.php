<?php

declare(strict_types=1);

?>

<div>
    <?php if (isset($tableHtml) && $tableHtml !== ''): ?>
        <?= $tableHtml ?>
    <?php else: ?>
        <div class="admin-panel p-6 text-center text-dark-muted">
            <i class="fa-solid fa-puzzle-piece text-4xl mb-3 text-dark-border"></i>
            <p><?= sanitize(__('admin.common.no_records_found')) ?></p>
        </div>
    <?php endif; ?>
</div>
