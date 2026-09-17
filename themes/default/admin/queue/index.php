<?php

declare(strict_types=1);
?>

<div class="space-y-6">
    <?php if ($thresholdExceeded): ?>
        <div class="rounded-xl border border-amber-500/40 bg-amber-500/10 px-4 py-3 text-sm text-amber-200" role="alert"><?= sanitize(__('admin.modules.queue.threshold_warning')) ?></div>
    <?php endif; ?>
    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-layer-group text-brand-600"></i>
                <span><?= sanitize(__('admin.modules.queue.title')) ?></span>
            </h1>
            <p class="text-sm text-dark-muted mt-1">
                <span><?= sanitize(__('admin.modules.queue.failed_jobs')) ?></span>
            </p>
        </div>
        <div class="flex items-center gap-3">
            <form action="<?= route('admin.queue.purge') ?>" method="POST" class="inline" data-confirm="<?= sanitize(__('admin.modules.queue.confirm_purge')) ?>" <?= confirmation_dataset(route('admin.queue.purge')) ?>>
                <?= csrf_field() ?>
                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all flex items-center gap-2">
                    <i class="fa-solid fa-trash-can"></i>
                    <span><?= sanitize(__('admin.modules.queue.purge')) ?></span>
                </button>
            </form>
        </div>
    </div>

    <div>
        <?= $tableHtml ?>
    </div>
</div>
