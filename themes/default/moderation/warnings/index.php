<?php

declare(strict_types=1);

$csrfToken = \App\Http\Middlewares\CsrfMiddleware::getToken();
?>
<div class="space-y-6">
    <div class="bg-dark-surface p-6 rounded-xl border border-dark-border">
        <h2 class="text-lg font-bold text-white mb-4"><?= sanitize(__('moderation.warn_user')) ?></h2>
        <form method="POST" action="<?= route('moderation.warnings') ?>" class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1"><?= sanitize(__('moderation.target')) ?> (<?= sanitize(__('moderation.user_id')) ?>)</label>
                <div class="input-icon-wrapper">
                    <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-user"></i></span>
                    <input type="number" name="target_user_id" placeholder="<?= sanitize(__('moderation.user_id')) ?>" required class="w-full bg-dark-card border border-dark-border rounded-lg px-3 py-2 text-white text-sm focus:border-indigo-500 focus:outline-none input-with-icon">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1"><?= sanitize(__('moderation.reason')) ?></label>
                <div class="input-icon-wrapper">
                    <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-list-check"></i></span>
                    <select name="reason_id" class="w-full bg-dark-card border border-dark-border rounded-lg px-3 py-2 text-white text-sm focus:border-indigo-500 focus:outline-none input-with-icon">
                        <option value=""><?= sanitize(__('moderation.reason')) ?>...</option>
                        <?php foreach ($reasons ?? [] as $r): ?>
                            <option value="<?= (int)$r->id ?>"><?= sanitize($r->title ?? $r->reason ?? '') ?> (<?= (int)($r->points ?? 20) ?> <?= sanitize(__('moderation.pts')) ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1"><?= sanitize(__('moderation.points')) ?></label>
                <div class="input-icon-wrapper">
                    <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-scale-unbalanced"></i></span>
                    <input type="number" name="points" placeholder="20" class="w-full bg-dark-card border border-dark-border rounded-lg px-3 py-2 text-white text-sm focus:border-indigo-500 focus:outline-none input-with-icon">
                </div>
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium transition">
                    <i class="fa-solid fa-triangle-exclamation mr-1.5"></i> <?= sanitize(__('moderation.warn_user')) ?>
                </button>
            </div>
        </form>
    </div>

    <div class="bg-dark-surface rounded-xl border border-dark-border overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-dark-border text-xs text-slate-400 uppercase bg-dark-card">
                        <th scope="col" class="p-4">#</th>
                        <th scope="col" class="p-4"><?= sanitize(__('moderation.target')) ?></th>
                        <th scope="col" class="p-4"><?= sanitize(__('moderation.points')) ?></th>
                        <th scope="col" class="p-4"><?= sanitize(__('moderation.reason')) ?></th>
                        <th scope="col" class="p-4"><?= sanitize(__('moderation.status')) ?></th>
                        <th scope="col" class="p-4"><?= sanitize(__('moderation.date')) ?></th>
                        <th scope="col" class="p-4 text-right"><?= sanitize(__('moderation.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dark-border">
                    <?php if (empty($warnings)): ?>
                        <tr><td colspan="7" class="p-4"><?= render_status_card(['variant' => 'neutral', 'icon' => 'fa-solid fa-inbox', 'title' => (string)__('moderation.no_records'), 'compact' => true]) ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($warnings as $w): ?>
                            <tr class="hover:bg-dark-hover transition">
                                <td class="p-4 text-slate-400">#<?= (int)$w->id ?></td>
                                <td class="p-4 font-medium text-white"><?= sanitize(str_replace(':id', (string)$w->user_id, __('moderation.user_label'))) ?></td>
                                <td class="p-4 text-amber-400 font-bold"><?= (int)$w->points ?></td>
                                <td class="p-4 text-slate-300"><?= sanitize($w->custom_reason ?? '') ?></td>
                                <td class="p-4">
                                    <span class="px-2 py-0.5 rounded text-xs font-semibold <?= $w->isActive() ? 'bg-amber-500/10 text-amber-400' : 'bg-slate-700 text-slate-400' ?>">
                                        <?= $w->isActive() ? sanitize(__('moderation.active')) : sanitize(__('moderation.revoked')) ?>
                                    </span>
                                </td>
                                <td class="p-4 text-slate-400 text-xs"><?= sanitize($w->created_at) ?></td>
                                <td class="p-4 text-right">
                                    <?php if ($w->isActive()): ?>
                                        <form method="POST" action="<?= route('moderation.warnings.revoke', ['id' => $w->id]) ?>" class="inline">
                                            <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
                                            <button type="submit" data-confirm="<?= sanitize(__('moderation.confirm_revoke')) ?>" class="px-2.5 py-1 bg-rose-600/10 text-rose-400 hover:bg-rose-600 hover:text-white rounded text-xs transition">
                                                <?= sanitize(__('moderation.revoke_warning')) ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
