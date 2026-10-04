<?php

declare(strict_types=1);

$csrfToken = \App\Http\Middlewares\CsrfMiddleware::getToken();
?>
<div class="space-y-6">
    <div class="bg-dark-surface p-4 rounded-xl border border-dark-border flex flex-wrap items-center justify-between gap-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
            <div class="input-icon-wrapper">
                <i class="fa-solid fa-folder input-icon-lead"></i>
                <select name="category_id" class="bg-dark-card border border-dark-border text-sm text-slate-200 rounded-lg px-3 py-2 input-with-icon">
                    <option value=""><?= sanitize(__('moderation.all')) ?> <?= sanitize(__('moderation.category')) ?></option>
                    <?php foreach ($categories ?? [] as $cat): ?>
                        <option value="<?= (int)$cat->id ?>" <?= (isset($filters['category_id']) && (int)$filters['category_id'] === (int)$cat->id) ? 'selected' : '' ?>>
                            <?= sanitize(localized_value($cat->name)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="input-icon-wrapper">
                <i class="fa-solid fa-clock-rotate-left input-icon-lead"></i>
                <select name="status" class="bg-dark-card border border-dark-border text-sm text-slate-200 rounded-lg px-3 py-2 input-with-icon">
                    <option value="active" <?= ($filters['status'] ?? '') === 'active' ? 'selected' : '' ?>><?= sanitize(__('moderation.active')) ?></option>
                    <option value="soft_deleted" <?= ($filters['status'] ?? '') === 'soft_deleted' ? 'selected' : '' ?>><?= sanitize(__('moderation.soft_deleted')) ?></option>
                </select>
            </div>
            <button type="submit" class="px-4 py-2 bg-dark-card border border-dark-border hover:bg-dark-hover text-white text-sm font-medium rounded-lg transition">
                <i class="fa-solid fa-filter mr-1.5"></i> <?= sanitize(__('moderation.filter')) ?>
            </button>
        </form>
    </div>

    <form method="POST" action="<?= route('moderation.threads.batch') ?>" id="batch-form">
        <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
        <div class="bg-dark-surface rounded-xl border border-dark-border overflow-hidden">
            <div class="p-4 border-b border-dark-border flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="input-icon-wrapper">
                        <i class="fa-solid fa-layer-group input-icon-lead"></i>
                        <select name="action" class="bg-dark-card border border-dark-border text-sm text-slate-200 rounded-lg px-3 py-1.5 input-with-icon">
                            <option value="delete"><?= sanitize(__('moderation.delete_thread')) ?></option>
                            <option value="restore"><?= sanitize(__('moderation.restore_thread')) ?></option>
                        </select>
                    </div>
                    <button type="submit" data-confirm="<?= sanitize(__('moderation.confirm_delete')) ?>" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-medium rounded-lg transition">
                        <?= sanitize(__('moderation.apply')) ?>
                    </button>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-dark-border text-xs text-slate-400 uppercase bg-dark-card">
                            <th scope="col" class="p-4 w-8"><input type="checkbox" id="select-all" class="form-checkbox table-checkbox" aria-label="<?= sanitize(__('admin.common.select_all')) ?>"></th>
                            <th scope="col" class="p-4"><?= sanitize(__('moderation.title')) ?></th>
                            <th scope="col" class="p-4"><?= sanitize(__('moderation.category')) ?></th>
                            <th scope="col" class="p-4"><?= sanitize(__('moderation.date')) ?></th>
                            <th scope="col" class="p-4 text-right"><?= sanitize(__('moderation.actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dark-border">
                        <?php if (empty($threads)): ?>
                            <tr><td colspan="5" class="p-4"><?= render_status_card(['variant' => 'neutral', 'icon' => 'fa-solid fa-inbox', 'title' => (string)__('moderation.no_records'), 'compact' => true]) ?></td></tr>
                        <?php else: ?>
                            <?php foreach ($threads as $t): ?>
                                <tr class="hover:bg-dark-hover transition">
                                    <td class="p-4"><input type="checkbox" name="thread_ids[]" value="<?= (int)$t->id ?>" class="thread-checkbox form-checkbox table-checkbox"></td>
                                    <td class="p-4">
                                        <div class="font-medium text-white"><?= sanitize($t->title) ?></div>
                                        <?php if (!empty($t->deleted_at)): ?>
                                            <span class="inline-block mt-1 text-xs px-2 py-0.5 rounded bg-rose-500/10 text-rose-400 font-semibold"><?= sanitize(__('moderation.soft_deleted')) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4 text-slate-300">#<?= (int)$t->category_id ?></td>
                                    <td class="p-4 text-slate-400 text-xs"><?= sanitize($t->created_at) ?></td>
                                    <td class="p-4 text-right space-x-2">
                                        <a href="<?= route('moderation.threads.edit', ['id' => $t->id]) ?>" class="px-2.5 py-1 bg-dark-card border border-dark-border hover:bg-dark-border rounded text-xs text-white transition">
                                            <?= sanitize(__('moderation.edit_thread')) ?>
                                        </a>
                                        <?php if (empty($t->deleted_at)): ?>
                                            <button type="submit" form="delete-form-<?= $t->id ?>" data-confirm="<?= sanitize(__('moderation.confirm_delete')) ?>" class="px-2.5 py-1 bg-rose-600/10 text-rose-400 hover:bg-rose-600 hover:text-white rounded text-xs transition">
                                                <?= sanitize(__('moderation.delete_thread')) ?>
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" form="restore-form-<?= $t->id ?>" data-confirm="<?= sanitize(__('moderation.confirm_restore')) ?>" class="px-2.5 py-1 bg-emerald-600/10 text-emerald-400 hover:bg-emerald-600 hover:text-white rounded text-xs transition">
                                                <?= sanitize(__('moderation.restore_thread')) ?>
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </form>

    <?php foreach ($threads ?? [] as $t): ?>
        <form id="delete-form-<?= $t->id ?>" method="POST" action="<?= route('moderation.threads.delete', ['id' => $t->id]) ?>" class="hidden">
            <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
        </form>
        <form id="restore-form-<?= $t->id ?>" method="POST" action="<?= route('moderation.threads.restore', ['id' => $t->id]) ?>" class="hidden">
            <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
        </form>
    <?php endforeach; ?>
</div>
