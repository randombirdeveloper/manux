<?php

declare(strict_types=1);

$csrfToken = \App\Http\Middlewares\CsrfMiddleware::getToken();
?>
<div class="space-y-6">
    <div class="bg-dark-surface p-6 rounded-xl border border-dark-border">
        <h2 class="text-lg font-bold text-white mb-4"><?= sanitize(__('moderation.ban_user')) ?></h2>
        <form method="POST" action="<?= route('moderation.bans') ?>" class="grid grid-cols-1 md:grid-cols-5 gap-4">
            <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1"><?= sanitize(__('moderation.target')) ?> (<?= sanitize(__('moderation.user_id')) ?>)</label>
                <div class="input-icon-wrapper">
                    <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-user"></i></span>
                    <input type="number" name="target_user_id" placeholder="<?= sanitize(__('moderation.user_id')) ?>" required class="w-full bg-dark-card border border-dark-border rounded-lg px-3 py-2 text-white text-sm focus:border-indigo-500 focus:outline-none input-with-icon">
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1"><?= sanitize(__('moderation.status')) ?></label>
                <div class="input-icon-wrapper">
                    <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-shield-halved"></i></span>
                    <select name="scope" id="ban-scope-select" class="w-full bg-dark-card border border-dark-border rounded-lg px-3 py-2 text-white text-sm focus:border-indigo-500 focus:outline-none input-with-icon">
                        <option value="category"><?= sanitize(__('moderation.scope_category')) ?></option>
                        <option value="site"><?= sanitize(__('moderation.scope_site')) ?></option>
                    </select>
                </div>
            </div>
            <div id="ban-category-container">
                <label class="block text-xs font-medium text-slate-300 mb-1"><?= sanitize(__('moderation.category')) ?></label>
                <div class="input-icon-wrapper">
                    <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-folder"></i></span>
                    <select name="category_id" class="w-full bg-dark-card border border-dark-border rounded-lg px-3 py-2 text-white text-sm focus:border-indigo-500 focus:outline-none input-with-icon">
                        <?php foreach ($categories ?? [] as $cat): ?>
                            <option value="<?= (int)$cat->id ?>"><?= sanitize(localized_value($cat->name)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-300 mb-1"><?= sanitize(__('moderation.reason')) ?></label>
                <div class="input-icon-wrapper">
                    <span class="input-icon-lead" aria-hidden="true"><i class="fa-solid fa-comment-dots"></i></span>
                    <input type="text" name="reason" placeholder="<?= sanitize(__('moderation.reason_placeholder')) ?>" required class="w-full bg-dark-card border border-dark-border rounded-lg px-3 py-2 text-white text-sm focus:border-indigo-500 focus:outline-none input-with-icon">
                </div>
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-lg text-sm font-medium transition">
                    <i class="fa-solid fa-ban mr-1.5"></i> <?= sanitize(__('moderation.ban_user')) ?>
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
                        <th scope="col" class="p-4"><?= sanitize(__('moderation.status')) ?></th>
                        <th scope="col" class="p-4"><?= sanitize(__('moderation.category')) ?></th>
                        <th scope="col" class="p-4"><?= sanitize(__('moderation.reason')) ?></th>
                        <th scope="col" class="p-4"><?= sanitize(__('moderation.expires_at')) ?></th>
                        <th scope="col" class="p-4 text-right"><?= sanitize(__('moderation.actions')) ?></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-dark-border">
                    <?php if (empty($bans)): ?>
                        <tr><td colspan="7" class="p-4"><?= render_status_card(['variant' => 'neutral', 'icon' => 'fa-solid fa-inbox', 'title' => (string)__('moderation.no_records'), 'compact' => true]) ?></td></tr>
                    <?php else: ?>
                        <?php foreach ($bans as $b): ?>
                            <tr class="hover:bg-dark-hover transition">
                                <td class="p-4 text-slate-400">#<?= (int)$b->id ?></td>
                                <td class="p-4 font-medium text-white"><?= sanitize(str_replace(':id', (string)$b->user_id, __('moderation.user_label'))) ?></td>
                                <td class="p-4">
                                    <span class="px-2 py-0.5 rounded text-xs font-semibold <?= $b->scope === 'site' ? 'bg-rose-500/10 text-rose-400' : 'bg-amber-500/10 text-amber-400' ?>">
                                        <?= $b->scope === 'site' ? sanitize(__('moderation.scope_site')) : sanitize(__('moderation.scope_category')) ?>
                                    </span>
                                </td>
                                <td class="p-4 text-slate-300"><?= $b->category_id ? '#' . (int)$b->category_id : '-' ?></td>
                                <td class="p-4 text-slate-200"><?= sanitize($b->reason) ?></td>
                                <td class="p-4 text-slate-400 text-xs"><?= $b->expires_at ? sanitize($b->expires_at) : sanitize(__('moderation.permanent')) ?></td>
                                <td class="p-4 text-right">
                                    <?php if ($b->isActive()): ?>
                                        <form method="POST" action="<?= sanitize(route('moderation.bans.revoke', ['id' => $b->id]), 'url') ?>" class="inline">
                                            <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
                                            <button type="submit" data-confirm="<?= sanitize(__('moderation.confirm_revoke')) ?>" class="px-2.5 py-1 bg-rose-600/10 text-rose-400 hover:bg-rose-600 hover:text-white rounded text-xs transition">
                                                <?= sanitize(__('moderation.revoke_ban')) ?>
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
