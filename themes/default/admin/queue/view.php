<?php

declare(strict_types=1);

?>
<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-layer-group"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.queue.details')) ?></span>
                </h1>
                <p class="admin-page-hero__subtitle">#<?= (int)$job->id ?> · <?= sanitize($job->queue) ?></p>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= sanitize(route('admin.queue')) ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= sanitize(__('admin.common.back')) ?></span>
            </a>
        </div>
    </div>
    <div class="admin-panel space-y-3">
        <h2 class="text-base font-bold text-white"><?= sanitize(__('admin.modules.queue.payload')) ?></h2>
        <pre class="p-4 bg-dark-bg rounded-lg border border-dark-border text-xs text-dark-muted font-mono overflow-auto"><code><?= sanitize((string)$formattedPayload) ?></code></pre>
    </div>
    <div class="admin-panel space-y-3">
        <h2 class="text-base font-bold text-white"><?= sanitize(__('admin.modules.queue.exception')) ?></h2>
        <pre class="p-4 bg-dark-bg rounded-lg border border-dark-border text-xs text-rose-300 font-mono overflow-auto"><code><?= sanitize($job->exception) ?></code></pre>
    </div>
</div>
