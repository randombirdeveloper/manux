<?php

declare(strict_types=1);

$csrfToken = \App\Http\Middlewares\CsrfMiddleware::getToken();
?>
<div class="space-y-6">
    <div class="bg-dark-surface p-4 rounded-xl border border-dark-border flex flex-wrap items-center justify-between gap-4">
        <form method="GET" class="flex flex-wrap items-center gap-3">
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

    <form method="POST" action="<?= route('moderation.posts.batch') ?>" id="posts-batch-form">
        <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
        <div class="bg-dark-surface rounded-xl border border-dark-border overflow-hidden">
            <div class="p-4 border-b border-dark-border flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="input-icon-wrapper">
                        <i class="fa-solid fa-layer-group input-icon-lead"></i>
                        <select name="action" class="bg-dark-card border border-dark-border text-sm text-slate-200 rounded-lg px-3 py-1.5 input-with-icon">
                            <option value="delete"><?= sanitize(__('moderation.delete_post')) ?></option>
                            <option value="restore"><?= sanitize(__('moderation.restore_post')) ?></option>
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
                            <th scope="col" class="p-4 w-8"><input type="checkbox" id="select-all-posts" class="form-checkbox table-checkbox" aria-label="<?= sanitize(__('admin.common.select_all')) ?>"></th>
                            <th scope="col" class="p-4"><?= sanitize(__('moderation.content')) ?></th>
                            <th scope="col" class="p-4"><?= sanitize(__('moderation.threads')) ?></th>
                            <th scope="col" class="p-4"><?= sanitize(__('moderation.date')) ?></th>
                            <th scope="col" class="p-4 text-right"><?= sanitize(__('moderation.actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-dark-border">
                        <?php if (empty($posts)): ?>
                            <tr><td colspan="5" class="p-4"><?= render_status_card(['variant' => 'neutral', 'icon' => 'fa-solid fa-inbox', 'title' => (string)__('moderation.no_records'), 'compact' => true]) ?></td></tr>
                        <?php else: ?>
                            <?php foreach ($posts as $p): ?>
                                <tr class="hover:bg-dark-hover transition">
                                    <td class="p-4"><input type="checkbox" name="post_ids[]" value="<?= (int)$p->id ?>" class="post-checkbox form-checkbox table-checkbox"></td>
                                    <td class="p-4">
                                        <div class="text-slate-200 line-clamp-2"><?= sanitize(mb_substr((string)$p->content, 0, 150)) ?></div>
                                        <?php if (!empty($p->deleted_at)): ?>
                                            <span class="inline-block mt-1 text-xs px-2 py-0.5 rounded bg-rose-500/10 text-rose-400 font-semibold"><?= sanitize(__('moderation.soft_deleted')) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4 text-slate-300">#<?= (int)$p->thread_id ?></td>
                                    <td class="p-4 text-slate-400 text-xs"><?= sanitize($p->created_at) ?></td>
                                    <td class="p-4 text-right space-x-2">
                                        <a href="<?= sanitize(route('moderation.posts.edit', ['id' => $p->id]), 'url') ?>" class="px-2.5 py-1 bg-dark-card border border-dark-border hover:bg-dark-border rounded text-xs text-white transition">
                                            <?= sanitize(__('moderation.edit_post')) ?>
                                        </a>
                                        <?php if (empty($p->deleted_at)): ?>
                                            <button type="submit" form="post-delete-<?= $p->id ?>" data-confirm="<?= sanitize(__('moderation.confirm_delete')) ?>" class="px-2.5 py-1 bg-rose-600/10 text-rose-400 hover:bg-rose-600 hover:text-white rounded text-xs transition">
                                                <?= sanitize(__('moderation.delete_post')) ?>
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" form="post-restore-<?= $p->id ?>" data-confirm="<?= sanitize(__('moderation.confirm_restore')) ?>" class="px-2.5 py-1 bg-emerald-600/10 text-emerald-400 hover:bg-emerald-600 hover:text-white rounded text-xs transition">
                                                <?= sanitize(__('moderation.restore_post')) ?>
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

    <?php foreach ($posts ?? [] as $p): ?>
        <form id="post-delete-<?= $p->id ?>" method="POST" action="<?= sanitize(route('moderation.posts.delete', ['id' => $p->id]), 'url') ?>" class="hidden">
            <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
        </form>
        <form id="post-restore-<?= $p->id ?>" method="POST" action="<?= sanitize(route('moderation.posts.restore', ['id' => $p->id]), 'url') ?>" class="hidden">
            <input type="hidden" name="_token" value="<?= sanitize($csrfToken) ?>">
        </form>
    <?php endforeach; ?>
</div>
