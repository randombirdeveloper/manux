<?php

declare(strict_types=1);

?>

<div class="admin-panel p-0 overflow-hidden">
    <div class="px-6 py-4 border-b border-dark-border flex items-center justify-between">
        <h3 class="admin-panel__title flex items-center gap-2">
            <i class="fa-solid fa-users text-brand-600"></i>
            <span><?= sanitize(__('admin.dashboard.recent_members')) ?></span>
        </h3>
        <a href="<?= route('admin.members') ?>" class="text-xs font-semibold text-brand-600 hover:text-brand-500 transition-colors"><?= sanitize(__('admin.dashboard.show_all')) ?></a>
    </div>

    <div class="hidden md:block admin-table-scroll">
        <table class="admin-table">
            <thead class="admin-table__head">
                <tr>
                    <th scope="col" class="admin-table__cell"><?= sanitize(__('admin.common.id')) ?></th>
                    <th scope="col" class="admin-table__cell"><?= sanitize(__('admin.common.user')) ?></th>
                    <th scope="col" class="admin-table__cell"><?= sanitize(__('admin.modules.members.email')) ?></th>
                    <th scope="col" class="admin-table__cell"><?= sanitize(__('admin.common.date')) ?></th>
                    <th scope="col" class="admin-table__cell"><?= sanitize(__('admin.common.status')) ?></th>
                    <th scope="col" class="admin-table__cell text-right"><?= sanitize(__('admin.common.actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($stats['recent_users'])): ?>
                    <?php foreach ($stats['recent_users'] as $user): ?>
                        <tr class="admin-table__row">
                            <td class="admin-table__cell text-dark-muted font-mono">#<?= $user->id ?></td>
                            <td class="admin-table__cell font-semibold text-white"><?= sanitize($user->username ?? '') ?></td>
                            <td class="admin-table__cell text-slate-300"><?= sanitize($user->email ?? '') ?></td>
                            <td class="admin-table__cell text-dark-muted font-mono"><?= sanitize(substr($user->created_at ?? date('Y-m-d'), 0, 10)) ?></td>
                            <td class="admin-table__cell">
                                <span class="badge <?= ($user->is_active ?? true) ? 'badge-emerald' : 'badge-rose' ?>">
                                    <?= ($user->is_active ?? true) ? __('admin.common.active') : __('admin.common.inactive') ?>
                                </span>
                            </td>
                            <td class="admin-table__cell text-right">
                                <a href="<?= route('admin.members') ?>" class="admin-btn admin-btn--primary"><?= sanitize(__('admin.common.details')) ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="admin-table__cell text-center text-dark-muted py-8">
                            <?= sanitize(__('admin.common.no_records_found')) ?>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <div class="block md:hidden p-4 space-y-4 divide-y divide-dark-border">
        <?php if (!empty($stats['recent_users'])): ?>
            <?php foreach ($stats['recent_users'] as $user): ?>
                <div class="space-y-2.5 pt-3">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-dark-muted"><?= sanitize(__('admin.common.user')) ?></span>
                        <span class="font-bold text-white"><?= sanitize($user->username ?? '') ?></span>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-dark-muted"><?= sanitize(__('admin.common.date')) ?></span>
                        <span class="text-slate-300"><?= sanitize(substr($user->created_at ?? date('Y-m-d'), 0, 10)) ?></span>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-dark-muted"><?= sanitize(__('admin.common.status')) ?></span>
                        <span class="badge <?= ($user->is_active ?? true) ? 'badge-emerald' : 'badge-rose' ?>">
                            <?= ($user->is_active ?? true) ? __('admin.common.active') : __('admin.common.inactive') ?>
                        </span>
                    </div>
                    <div class="flex items-center justify-between pt-2 border-t border-dark-border/40">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-dark-muted">#<?= $user->id ?></span>
                        <a href="<?= route('admin.members') ?>" class="admin-btn admin-btn--primary"><?= sanitize(__('admin.common.details')) ?></a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="p-4 text-center text-dark-muted">
                <?= sanitize(__('admin.common.no_records_found')) ?>
            </div>
        <?php endif; ?>
    </div>
</div>
