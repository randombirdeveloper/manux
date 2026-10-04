<?php

declare(strict_types=1);

?>
<div class="space-y-6">
    <div class="flex items-center gap-2 border-b border-dark-border pb-4">
        <a href="<?= route('moderation.reports', ['status' => 'pending']) ?>" class="px-4 py-2 rounded-lg text-sm font-medium transition <?= ($statusFilter ?? 'pending') === 'pending' ? 'bg-indigo-600 text-white' : 'bg-dark-surface text-slate-400 hover:text-white' ?>">
            <?= sanitize(__('report.status.pending')) ?>
        </a>
        <a href="<?= route('moderation.reports', ['status' => 'investigating']) ?>" class="px-4 py-2 rounded-lg text-sm font-medium transition <?= ($statusFilter ?? '') === 'investigating' ? 'bg-indigo-600 text-white' : 'bg-dark-surface text-slate-400 hover:text-white' ?>">
            <?= sanitize(__('report.status.investigating')) ?>
        </a>
        <a href="<?= route('moderation.reports', ['status' => 'resolved']) ?>" class="px-4 py-2 rounded-lg text-sm font-medium transition <?= ($statusFilter ?? '') === 'resolved' ? 'bg-indigo-600 text-white' : 'bg-dark-surface text-slate-400 hover:text-white' ?>">
            <?= sanitize(__('report.status.resolved')) ?>
        </a>
        <a href="<?= route('moderation.reports', ['status' => 'dismissed']) ?>" class="px-4 py-2 rounded-lg text-sm font-medium transition <?= ($statusFilter ?? '') === 'dismissed' ? 'bg-indigo-600 text-white' : 'bg-dark-surface text-slate-400 hover:text-white' ?>">
            <?= sanitize(__('report.status.dismissed')) ?>
        </a>
    </div>

    <div class="bg-dark-surface rounded-xl border border-dark-border overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-dark-border text-xs text-slate-400 uppercase bg-dark-card">
                        <th scope="col" class="p-4">#</th>
                        <th scope="col" class="p-4"><?= sanitize(__('moderation.target')) ?></th>
                        <th scope="col" class="p-4"><?= sanitize(__('moderation.reason')) ?></th>
                        <th scope="col" class="p-4"><?= sanitize(__('moderation.date')) ?></th>
                        <th scope="col" class="p-4 text-right"><?= sanitize(__('moderation.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dark-border">
                    <?php if (empty($reports)): ?>
                        <tr><td colspan="5" class="p-4"><?= render_status_card(['variant' => 'neutral', 'icon' => 'fa-solid fa-inbox', 'title' => (string)__('moderation.no_records'), 'compact' => true]) ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($reports as $r): ?>
                            <tr class="hover:bg-dark-hover transition">
                                <td class="p-4 text-slate-400">#<?= (int)$r->id ?></td>
                                <td class="p-4 font-medium text-white capitalize"><?= sanitize($r->target_type) ?> #<?= (int)$r->target_id ?></td>
                                <td class="p-4 text-slate-300"><?= sanitize($r->reason) ?></td>
                                <td class="p-4 text-slate-400 text-xs"><?= sanitize($r->created_at) ?></td>
                                <td class="p-4 text-right">
                                    <a href="<?= sanitize(route('moderation.reports.show', ['id' => $r->id]), 'url') ?>" class="px-3 py-1 bg-dark-card border border-dark-border hover:bg-dark-border rounded text-xs text-white transition">
                                        <?= sanitize(__('moderation.details')) ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
