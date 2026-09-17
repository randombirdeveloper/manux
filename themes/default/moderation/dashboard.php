<?php

declare(strict_types=1);

?>
<div class="space-y-6">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-dark-surface p-6 rounded-xl border border-dark-border flex items-center gap-4">
            <div class="w-12 h-12 rounded-lg bg-amber-500/10 text-amber-500 flex items-center justify-center text-2xl">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div>
                <p class="text-sm text-slate-400 font-medium"><?= sanitize(__('moderation.pending_reports')) ?></p>
                <h3 class="text-2xl font-bold text-white mt-1"><?= (int)($pendingReportsCount ?? 0) ?></h3>
            </div>
        </div>
        <div class="bg-dark-surface p-6 rounded-xl border border-dark-border flex items-center gap-4">
            <div class="w-12 h-12 rounded-lg bg-rose-500/10 text-rose-500 flex items-center justify-center text-2xl">
                <i class="fa-solid fa-ban"></i>
            </div>
            <div>
                <p class="text-sm text-slate-400 font-medium"><?= sanitize(__('moderation.active_bans')) ?></p>
                <h3 class="text-2xl font-bold text-white mt-1"><?= (int)($activeBansCount ?? 0) ?></h3>
            </div>
        </div>
        <div class="bg-dark-surface p-6 rounded-xl border border-dark-border flex items-center gap-4">
            <div class="w-12 h-12 rounded-lg bg-indigo-500/10 text-indigo-500 flex items-center justify-center text-2xl">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <div>
                <p class="text-sm text-slate-400 font-medium"><?= sanitize(__('moderation.panel_title')) ?></p>
                <h3 class="text-sm font-semibold text-emerald-400 mt-1"><?= sanitize(__('moderation.active')) ?></h3>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-dark-surface rounded-xl border border-dark-border overflow-hidden">
            <div class="px-6 py-4 border-b border-dark-border flex items-center justify-between">
                <h3 class="font-bold text-white text-base"><?= sanitize(__('moderation.pending_reports')) ?></h3>
                <a href="<?= route('moderation.reports') ?>" class="text-xs text-indigo-400 hover:text-indigo-300 font-medium">
                    <?= sanitize(__('moderation.all')) ?> &rarr;
                </a>
            </div>
            <div class="divide-y divide-dark-border">
                <?php if (empty($recentReports)): ?>
                    <div class="p-4">
                        <?= render_status_card(['variant' => 'neutral', 'icon' => 'fa-solid fa-inbox', 'title' => (string)__('moderation.no_records'), 'compact' => true]) ?>
                    </div>
                <?php else: ?>
                    <?php foreach ($recentReports as $report): ?>
                        <div class="p-4 flex items-center justify-between hover:bg-dark-hover transition">
                            <div>
                                <span class="text-xs font-semibold text-amber-400 uppercase tracking-wider"><?= sanitize($report->target_type) ?> #<?= (int)$report->target_id ?></span>
                                <p class="text-sm text-slate-200 mt-0.5"><?= sanitize($report->reason) ?></p>
                            </div>
                            <a href="<?= route('moderation.reports.show', ['id' => $report->id]) ?>" class="px-3 py-1 bg-dark-card border border-dark-border hover:bg-dark-border rounded text-xs text-white transition">
                                <?= sanitize(__('moderation.details')) ?>
                            </a>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="bg-dark-surface rounded-xl border border-dark-border overflow-hidden">
            <div class="px-6 py-4 border-b border-dark-border flex items-center justify-between">
                <h3 class="font-bold text-white text-base"><?= sanitize(__('moderation.recent_actions')) ?></h3>
                <a href="<?= route('moderation.audit') ?>" class="text-xs text-indigo-400 hover:text-indigo-300 font-medium">
                    <?= sanitize(__('moderation.all')) ?> &rarr;
                </a>
            </div>
            <div class="divide-y divide-dark-border">
                <?php if (empty($recentAudit)): ?>
                    <div class="p-4">
                        <?= render_status_card(['variant' => 'neutral', 'icon' => 'fa-solid fa-inbox', 'title' => (string)__('moderation.no_records'), 'compact' => true]) ?>
                    </div>
                <?php else: ?>
                    <?php foreach ($recentAudit as $log): ?>
                        <div class="p-4 flex items-center justify-between hover:bg-dark-hover transition text-sm">
                            <div>
                                <span class="font-mono text-xs text-indigo-400"><?= sanitize($log->action) ?></span>
                                <p class="text-xs text-slate-400 mt-0.5"><?= sanitize($log->created_at) ?></p>
                            </div>
                            <span class="text-xs text-slate-300"><?= sanitize($log->entity_type) ?> #<?= sanitize($log->entity_id) ?></span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
