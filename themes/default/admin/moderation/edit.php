<?php

declare(strict_types=1);
?>

<div class="space-y-6 max-w-4xl mx-auto">
    <div class="flex items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white flex items-center gap-3 m-0">
                <i class="fa-solid fa-triangle-exclamation text-brand-600"></i>
                <span><?= sanitize($pageTitle) ?></span>
            </h1>
        </div>
        <a href="<?= route('admin.moderation') ?>" class="bg-dark-surface hover:bg-dark-elevated text-dark-muted hover:text-white text-xs font-semibold px-4 py-2 rounded-lg border border-dark-border transition-all flex items-center gap-2">
            <i class="fa-solid fa-arrow-left"></i>
            <span><?= sanitize(__('admin.common.back')) ?></span>
        </a>
    </div>

    <div class="bg-dark-surface border border-dark-border rounded-xl p-6 space-y-4">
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
                <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-4 py-2 rounded-lg transition-all">
                    <?= sanitize(__('admin.modules.moderation.resolve')) ?>
                </button>
            </form>
            <form action="<?= route('admin.moderation.dismiss', ['id' => $report->id]) ?>" method="POST">
                <?= csrf_field() ?>
                <button type="submit" class="bg-slate-700 hover:bg-slate-600 text-white text-xs font-semibold px-4 py-2 rounded-lg transition-all">
                    <?= sanitize(__('admin.modules.moderation.dismiss')) ?>
                </button>
            </form>
        </div>
    </div>
</div>
