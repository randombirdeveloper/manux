<?php

declare(strict_types=1);
?>

<div class="admin-page-container">
    <?php if ($thresholdExceeded): ?>
        <div class="rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-200" role="alert"><?= sanitize(__('admin.modules.queue.threshold_warning')) ?></div>
    <?php endif; ?>
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-layer-group"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.queue.title')) ?></span>
                </h1>
                <p class="admin-page-hero__subtitle">
                    <span><?= sanitize(__('admin.modules.queue.failed_jobs')) ?></span>
                </p>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <form action="<?= route('admin.queue.purge') ?>" method="POST" class="inline" data-confirm="<?= sanitize(__('admin.modules.queue.confirm_purge')) ?>" <?= confirmation_dataset(route('admin.queue.purge')) ?>>
                <?= csrf_field() ?>
                <button type="submit" class="admin-btn admin-btn--secondary">
                    <i class="fa-solid fa-trash-can text-rose-400"></i>
                    <span><?= sanitize(__('admin.modules.queue.purge')) ?></span>
                </button>
            </form>
        </div>
    </div>

    <div>
        <?= $tableHtml ?>
    </div>
</div>
