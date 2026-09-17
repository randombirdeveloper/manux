<?php

declare(strict_types=1);

?>
<div class="skeleton-thread-list space-y-3" role="status" aria-label="<?= sanitize((string)__('components.skeleton.loading')) ?>">
    <span class="sr-only"><?= sanitize((string)__('components.skeleton.loading')) ?></span>
    <?php for ($i = 0; $i < 5; $i++): ?>
        <div class="skeleton-card bg-dark-surface/50 rounded-xl p-4 flex items-center justify-between gap-4 border border-dark-border/40">
            <div class="flex items-center gap-3.5 flex-1 min-w-0">
                <div class="skeleton-avatar"></div>
                <div class="space-y-2 flex-1 min-w-0">
                    <div class="skeleton-line w-3-4"></div>
                    <div class="skeleton-line w-1-4"></div>
                </div>
            </div>
            <div class="hidden sm:flex items-center gap-4">
                <div class="skeleton-badge"></div>
                <div class="skeleton-avatar"></div>
            </div>
        </div>
    <?php endfor; ?>
</div>
