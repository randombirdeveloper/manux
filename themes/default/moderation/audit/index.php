<?php

declare(strict_types=1);

?>
<div class="space-y-6">
    <div class="bg-dark-surface p-4 rounded-xl border border-dark-border flex items-center justify-between gap-4">
        <form method="GET" class="flex items-center gap-3">
            <div class="input-icon-wrapper">
                <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-filter"></i></span>
                <input type="text" name="action" value="<?= sanitize($actionFilter ?? '') ?>" placeholder="<?= sanitize(__('moderation.audit')) ?>..." class="bg-dark-card border border-dark-border text-sm text-slate-200 rounded-lg px-3 py-2 input-with-icon">
            </div>
            <button type="submit" class="px-4 py-2 bg-dark-card border border-dark-border hover:bg-dark-hover text-white text-sm font-medium rounded-lg transition">
                <i class="fa-solid fa-filter mr-1.5"></i> <?= sanitize(__('moderation.filter')) ?>
            </button>
        </form>
    </div>

    <div class="bg-dark-surface rounded-xl border border-dark-border overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-dark-border text-xs text-slate-400 uppercase bg-dark-card">
                        <th scope="col" class="p-4">#</th>
                        <th scope="col" class="p-4"><?= sanitize(__('moderation.moderator')) ?></th>
                        <th scope="col" class="p-4"><?= sanitize(__('moderation.actions')) ?></th>
                        <th scope="col" class="p-4"><?= sanitize(__('moderation.target')) ?></th>
                        <th scope="col" class="p-4"><?= sanitize(__('moderation.details')) ?></th>
                        <th scope="col" class="p-4"><?= sanitize(__('moderation.date')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dark-border">
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="6" class="p-4"><?= render_status_card(['variant' => 'neutral', 'icon' => 'fa-solid fa-inbox', 'title' => (string)__('moderation.no_records'), 'compact' => true]) ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $l): ?>
                            <tr class="hover:bg-dark-hover transition">
                                <td class="p-4 text-slate-400">#<?= (int)$l->id ?></td>
                                <td class="p-4 font-medium text-white"><?= sanitize($users[(int)$l->user_id]->username ?? str_replace(':id', (string)$l->user_id, __('moderation.user_label'))) ?></td>
                                <td class="p-4 font-mono text-xs text-indigo-400"><?= sanitize($l->action) ?></td>
                                <td class="p-4 text-slate-300"><?= sanitize($l->entity_type) ?> #<?= sanitize($l->entity_id) ?></td>
                                <td class="p-4 text-slate-400 text-xs font-mono max-w-xs truncate"><?= sanitize($l->changes_json ?? '') ?></td>
                                <td class="p-4 text-slate-400 text-xs"><?= sanitize($l->created_at) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
