<?php

declare(strict_types=1);
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-cloud-arrow-up text-brand-400 text-2xl"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('migration.title')) ?></span>
                </h1>
                <p class="text-sm text-dark-muted mt-1">
                    <?= sanitize(__('migration.subtitle')) ?>
                </p>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.migration.wizard') ?>" class="admin-btn admin-btn--primary">
                <i class="fa-solid fa-wand-magic-sparkles mr-1.5"></i>
                <span><?= sanitize(__('migration.new_migration')) ?></span>
            </a>
        </div>
    </div>

    <div class="admin-card overflow-hidden mt-6">
        <div class="px-6 py-4 border-b border-dark-border flex items-center justify-between">
            <h3 class="text-base font-semibold text-white">
                <?= sanitize(__('migration.runs_history')) ?>
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-dark-border bg-dark-bg/40 text-xs font-semibold text-dark-muted uppercase tracking-wider">
                        <th class="py-3.5 px-4"><?= sanitize(__('migration.run_uuid')) ?></th>
                        <th class="py-3.5 px-4"><?= sanitize(__('migration.platform')) ?></th>
                        <th class="py-3.5 px-4"><?= sanitize(__('migration.mode')) ?></th>
                        <th class="py-3.5 px-4"><?= sanitize(__('migration.status')) ?></th>
                        <th class="py-3.5 px-4"><?= sanitize(__('migration.started_at')) ?></th>
                        <th class="py-3.5 px-4 text-right"><?= sanitize(__('admin.common.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dark-border text-sm">
                    <?php if (empty($runs)): ?>
                        <tr>
                            <td colspan="6" class="py-12 text-center text-dark-muted">
                                <i class="fa-solid fa-inbox text-3xl mb-3 block text-dark-muted/40"></i>
                                <?= sanitize(__('migration.no_runs_found')) ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($runs as $r): ?>
                            <tr class="hover:bg-dark-bg/20 transition-colors">
                                <td class="py-3 px-4 font-mono text-xs text-brand-400">
                                    <?= sanitize(substr($r->runUuid, 0, 8)) ?>...
                                </td>
                                <td class="py-3 px-4 font-medium text-white uppercase text-xs">
                                    <?= sanitize($r->sourcePlatform) ?>
                                </td>
                                <td class="py-3 px-4 text-dark-muted text-xs capitalize">
                                    <?= sanitize($r->mode) ?>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold <?= $r->status === 'completed' ? 'bg-emerald-500/10 text-emerald-400 border border-emerald-500/20' : ($r->status === 'failed' ? 'bg-rose-500/10 text-rose-400 border border-rose-500/20' : 'bg-amber-500/10 text-amber-400 border border-amber-500/20') ?>">
                                        <?= sanitize($r->status) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-xs text-dark-muted">
                                    <?= sanitize((string)$r->createdAt) ?>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="<?= route('admin.migration.report', ['uuid' => $r->runUuid]) ?>" class="px-3 py-1 rounded text-xs bg-dark-bg hover:bg-dark-border text-white border border-dark-border transition">
                                            <?= sanitize(__('migration.view_report')) ?>
                                        </a>
                                        <?php if ($r->status === 'in_progress' || $r->status === 'paused'): ?>
                                            <a href="<?= route('admin.migration.wizard', ['uuid' => $r->runUuid]) ?>" class="px-3 py-1 rounded text-xs bg-brand-600/20 hover:bg-brand-600 text-brand-400 hover:text-white transition">
                                                <?= sanitize(__('migration.resume')) ?>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
