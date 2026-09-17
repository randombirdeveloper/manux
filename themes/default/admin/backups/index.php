<?php

declare(strict_types=1);
?>

<div class="space-y-6">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-database text-brand-600"></i>
                <span><?= sanitize(__('admin.modules.backups.title')) ?></span>
            </h1>
            <p class="text-xs text-dark-muted mt-1 m-0">
                <?= sanitize(__('admin.modules.backups.subtitle')) ?>
            </p>
        </div>
        <div class="flex items-center gap-3">
            <a href="<?= route('admin.backups.add') ?>" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-4 py-2 rounded-full flex items-center gap-2 transition-all no-underline shadow-lg shadow-brand-600/20">
                <i class="fa-solid fa-plus"></i>
                <span><?= sanitize(__('admin.modules.backups.create_backup')) ?></span>
            </a>
        </div>
    </div>

    <?php if (!empty($scheduleFormHtml)): ?>
    <div class="bg-dark-surface border border-dark-border rounded-2xl p-6 shadow-xl space-y-4">
        <div class="flex items-center justify-between border-b border-dark-border/60 pb-3">
            <h3 class="text-sm font-bold text-brand-400 m-0 flex items-center gap-2">
                <i class="fa-solid fa-clock-rotate-left"></i>
                <span><?= sanitize(__('admin.modules.backups.auto_schedule')) ?></span>
            </h3>
            <?php if (!empty($scheduleSettings['last_run_at'])): ?>
                <span class="text-[11px] text-dark-muted font-mono">
                    <?= sanitize(__('admin.modules.backups.last_auto_backup')) ?>: <?= sanitize((string)$scheduleSettings['last_run_at']) ?>
                </span>
            <?php endif; ?>
        </div>
        <?= $scheduleFormHtml ?>
    </div>
    <?php endif; ?>

    <div class="bg-dark-surface border border-dark-border rounded-2xl p-6 shadow-xl space-y-4">
        <h3 class="text-sm font-bold text-white m-0 flex items-center gap-2">
            <i class="fa-solid fa-box-archive text-dark-muted"></i>
            <span><?= sanitize(__('admin.modules.backups.title')) ?></span>
        </h3>
        <?= $tableHtml ?>
    </div>
</div>

