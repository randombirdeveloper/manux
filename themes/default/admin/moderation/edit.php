<?php

declare(strict_types=1);
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize($pageTitle) ?></span>
                </h1>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.moderation') ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= sanitize(__('admin.common.back')) ?></span>
            </a>
        </div>
    </div>

    <div class="admin-panel space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pb-4 border-b border-dark-border">
            <div>
                <span class="text-xs text-dark-muted block uppercase font-semibold"><?= sanitize(__('admin.modules.moderation.reporter')) ?></span>
                <span class="text-white font-bold"><?= sanitize($reporter?->username ?? __('messages.unknown_user', ['id' => $report->reporter_id])) ?></span>
            </div>
            <div>
                <span class="text-xs text-dark-muted block uppercase font-semibold"><?= sanitize(__('admin.modules.moderation.target_type')) ?></span>
                <span class="text-white font-bold uppercase"><?= sanitize($report->target_type) ?> #<?= $report->target_id ?></span>
            </div>
            <div>
                <span class="text-xs text-dark-muted block uppercase font-semibold"><?= sanitize(__('admin.common.date')) ?></span>
                <span class="text-dark-muted font-mono text-sm"><?= sanitize($report->created_at ?? '') ?></span>
            </div>
        </div>

        <div>
            <span class="text-xs text-dark-muted block uppercase font-semibold mb-2"><?= sanitize(__('admin.modules.moderation.reason')) ?></span>
            <div class="p-4 bg-dark-bg rounded-lg border border-dark-border text-slate-200 text-sm whitespace-pre-wrap leading-relaxed">
                <?= sanitize((string)$report->reason) ?>
            </div>
        </div>

        <div class="flex items-center gap-3 pt-4 border-t border-dark-border">
            <form action="<?= route('admin.moderation.resolve', ['id' => $report->id]) ?>" method="POST">
                <?= csrf_field() ?>
                <button type="submit" class="admin-btn admin-btn--primary">
                    <i class="fa-solid fa-check mr-1.5"></i>
                    <span><?= sanitize(__('admin.modules.moderation.resolve')) ?></span>
                </button>
            </form>
            <form action="<?= route('admin.moderation.dismiss', ['id' => $report->id]) ?>" method="POST">
                <?= csrf_field() ?>
                <button type="submit" class="admin-btn admin-btn--secondary">
                    <i class="fa-solid fa-xmark mr-1.5"></i>
                    <span><?= sanitize(__('admin.modules.moderation.dismiss')) ?></span>
                </button>
            </form>
        </div>
    </div>
</div>
