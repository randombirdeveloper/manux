<?php

declare(strict_types=1);

$csrfToken = \App\Http\Middlewares\CsrfMiddleware::getToken();
?>
<div class="space-y-6 max-w-4xl mx-auto">
    <div class="bg-dark-surface p-6 rounded-xl border border-dark-border space-y-6">
        <div class="flex items-center justify-between border-b border-dark-border pb-4">
            <h2 class="text-lg font-bold text-white"><?= sanitize(__('moderation.reports')) ?> #<?= (int)$report->id ?></h2>
            <span class="px-3 py-1 rounded-full text-xs font-semibold bg-amber-500/10 text-amber-400 capitalize">
                <?= sanitize($report->getStatus()->toLegacyString()) ?>
            </span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div class="bg-dark-card p-4 rounded-lg border border-dark-border">
                <span class="text-xs text-slate-400 block mb-1"><?= sanitize(__('moderation.reporter')) ?></span>
                <span class="font-medium text-white"><?= sanitize($reporter->username ?? str_replace(':id', (string)$report->reporter_id, __('moderation.user_label'))) ?></span>
            </div>
            <div class="bg-dark-card p-4 rounded-lg border border-dark-border">
                <span class="text-xs text-slate-400 block mb-1"><?= sanitize(__('moderation.target')) ?></span>
                <span class="font-medium text-white capitalize"><?= sanitize($report->target_type) ?> #<?= (int)$report->target_id ?></span>
            </div>
        </div>

        <div class="bg-dark-card p-4 rounded-lg border border-dark-border">
            <span class="text-xs text-slate-400 block mb-1"><?= sanitize(__('moderation.reason')) ?></span>
            <p class="text-slate-200 text-sm"><?= sanitize($report->reason) ?></p>
        </div>

        <?php if ($target): ?>
            <div class="bg-dark-card p-4 rounded-lg border border-dark-border">
                <span class="text-xs text-slate-400 block mb-1"><?= sanitize(__('moderation.content')) ?></span>
                <div class="text-slate-200 text-sm whitespace-pre-wrap font-mono p-3 bg-dark-surface rounded border border-dark-border">
                    <?= sanitize(isset($target->content) ? (string)$target->content : (isset($target->title) ? (string)$target->title : '')) ?>
                </div>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= sanitize(route('moderation.reports.update', ['id' => $report->id]), 'url') ?>" class="flex items-center gap-3 pt-4 border-t border-dark-border">
            <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
            <button type="submit" name="action" value="resolve" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-sm font-medium transition">
                <i class="fa-solid fa-check mr-1.5"></i> <?= sanitize(__('moderation.resolve')) ?>
            </button>
            <button type="submit" name="action" value="dismiss" class="px-4 py-2 bg-slate-700 hover:bg-slate-600 text-white rounded-lg text-sm font-medium transition">
                <i class="fa-solid fa-xmark mr-1.5"></i> <?= sanitize(__('moderation.dismiss')) ?>
            </button>
            <button type="submit" name="action" value="investigating" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-sm font-medium transition">
                <i class="fa-solid fa-magnifying-glass mr-1.5"></i> <?= sanitize(__('report.status.investigating')) ?>
            </button>
            <a href="<?= route('moderation.reports') ?>" class="ml-auto px-4 py-2 bg-dark-card border border-dark-border text-slate-300 hover:text-white rounded-lg text-sm font-medium transition">
                <?= sanitize(__('moderation.cancel')) ?>
            </a>
        </form>
    </div>
</div>
