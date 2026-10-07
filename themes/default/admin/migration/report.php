<?php

declare(strict_types=1);
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-file-shield text-brand-400 text-2xl"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('migration.report_title')) ?></span>
                </h1>
                <p class="text-sm text-dark-muted mt-1 font-mono">
                    <?= sanitize($run->run_uuid) ?> (<?= sanitize($run->source_platform) ?>)
                </p>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.migration') ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left mr-1.5"></i>
                <span><?= sanitize(__('migration.back_to_dashboard')) ?></span>
            </a>
            <?php if ($run->status !== 'rolled_back'): ?>
                <button type="button" id="btn-rollback" class="admin-btn admin-btn--danger" data-confirm="<?= sanitize(__('migration.confirm_rollback_msg')) ?>">
                    <i class="fa-solid fa-rotate-left mr-1.5"></i>
                    <span><?= sanitize(__('migration.rollback_run')) ?></span>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mt-6 mb-6">
        <div class="admin-card p-4">
            <span class="text-xs font-semibold text-dark-muted uppercase block mb-1"><?= sanitize(__('migration.status')) ?></span>
            <span class="text-lg font-bold <?= $run->status === 'completed' ? 'text-emerald-400' : 'text-amber-400' ?> capitalize"><?= sanitize($run->status) ?></span>
        </div>
        <div class="admin-card p-4">
            <span class="text-xs font-semibold text-dark-muted uppercase block mb-1"><?= sanitize(__('migration.platform')) ?></span>
            <span class="text-lg font-bold text-white uppercase"><?= sanitize($run->source_platform) ?></span>
        </div>
        <div class="admin-card p-4">
            <span class="text-xs font-semibold text-dark-muted uppercase block mb-1"><?= sanitize(__('migration.mode')) ?></span>
            <span class="text-lg font-bold text-white capitalize"><?= sanitize($run->mode) ?></span>
        </div>
        <div class="admin-card p-4">
            <span class="text-xs font-semibold text-dark-muted uppercase block mb-1"><?= sanitize(__('migration.total_issues')) ?></span>
            <span class="text-lg font-bold <?= count($issues) > 0 ? 'text-amber-400' : 'text-emerald-400' ?>"><?= count($issues) ?></span>
        </div>
    </div>

    <div class="admin-card p-6 mb-6">
        <h3 class="text-base font-semibold text-white mb-4"><?= sanitize(__('migration.steps_summary')) ?></h3>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-dark-border text-xs font-semibold text-dark-muted uppercase">
                        <th class="py-2.5 px-3"><?= sanitize(__('migration.step_name')) ?></th>
                        <th class="py-2.5 px-3"><?= sanitize(__('migration.status')) ?></th>
                        <th class="py-2.5 px-3"><?= sanitize(__('migration.processed')) ?></th>
                        <th class="py-2.5 px-3"><?= sanitize(__('migration.failed')) ?></th>
                        <th class="py-2.5 px-3"><?= sanitize(__('migration.progress')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dark-border text-sm">
                    <?php foreach (($status['steps'] ?? []) as $st): ?>
                        <tr>
                            <td class="py-2.5 px-3 font-medium text-white capitalize"><?= sanitize((string)$st['key']) ?></td>
                            <td class="py-2.5 px-3"><span class="px-2 py-0.5 rounded text-xs <?= $st['status'] === 'completed' ? 'bg-emerald-500/10 text-emerald-400' : 'bg-amber-500/10 text-amber-400' ?>"><?= sanitize((string)$st['status']) ?></span></td>
                            <td class="py-2.5 px-3"><?= (int)$st['processed'] ?> / <?= (int)$st['total'] ?></td>
                            <td class="py-2.5 px-3 text-rose-400"><?= (int)$st['failed'] ?></td>
                            <td class="py-2.5 px-3"><?= (int)$st['progress'] ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="admin-card p-6">
        <h3 class="text-base font-semibold text-white mb-4"><?= sanitize(__('migration.issues_log')) ?></h3>
        <?php if (empty($issues)): ?>
            <p class="text-sm text-dark-muted text-center py-6"><?= sanitize(__('migration.no_issues_recorded')) ?></p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-dark-border text-xs font-semibold text-dark-muted uppercase">
                            <th class="py-2 px-3"><?= sanitize(__('migration.severity')) ?></th>
                            <th class="py-2 px-3"><?= sanitize(__('migration.code')) ?></th>
                            <th class="py-2 px-3"><?= sanitize(__('migration.entity')) ?></th>
                            <th class="py-2 px-3"><?= sanitize(__('migration.source_id')) ?></th>
                            <th class="py-2 px-3"><?= sanitize(__('migration.message')) ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dark-border text-xs">
                        <?php foreach ($issues as $iss): ?>
                            <tr>
                                <td class="py-2 px-3"><span class="px-2 py-0.5 rounded text-xs <?= $iss->severity === 'critical' || $iss->severity === 'error' ? 'bg-rose-500/10 text-rose-400' : 'bg-amber-500/10 text-amber-400' ?>"><?= sanitize($iss->severity) ?></span></td>
                                <td class="py-2 px-3 font-mono"><?= sanitize($iss->issue_code) ?></td>
                                <td class="py-2 px-3"><?= sanitize((string)$iss->entity_type) ?></td>
                                <td class="py-2 px-3 font-mono"><?= sanitize((string)$iss->source_id) ?></td>
                                <td class="py-2 px-3 text-dark-muted"><?= sanitize($iss->message) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
