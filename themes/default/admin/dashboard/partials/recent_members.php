<?php

declare(strict_types=1);

?>

<div class="bg-dark-surface border border-dark-border rounded-xl overflow-hidden shadow-md">
    <div class="px-6 py-4 border-b border-dark-border flex items-center justify-between">
        <h3 class="text-base font-bold text-white m-0 flex items-center gap-2">
            <i class="fa-solid fa-users text-brand-600"></i>
            <span><?= sanitize(__('admin.dashboard.recent_members')) ?></span>
        </h3>
        <a href="<?= route('admin.members') ?>" class="text-xs font-semibold text-brand-600 hover:text-brand-500 transition-colors"><?= sanitize(__('admin.dashboard.show_all')) ?></a>
    </div>

    
    <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-dark-bg/80 text-dark-muted uppercase tracking-wider font-semibold border-b border-dark-border">
                <tr>
                    <th class="px-6 py-3"><?= sanitize(__('admin.common.id')) ?></th>
                    <th class="px-6 py-3"><?= sanitize(__('admin.common.user')) ?></th>
                    <th class="px-6 py-3"><?= sanitize(__('admin.modules.members.email')) ?></th>
                    <th class="px-6 py-3"><?= sanitize(__('admin.common.date')) ?></th>
                    <th class="px-6 py-3"><?= sanitize(__('admin.common.status')) ?></th>
                    <th class="px-6 py-3 text-right"><?= sanitize(__('admin.common.actions')) ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-dark-border">
                <?php if (!empty($stats['recent_users'])): ?>
                    <?php foreach ($stats['recent_users'] as $user): ?>
                        <tr class="hover:bg-dark-hover/50 transition-colors">
                            <td class="px-6 py-4 text-dark-muted font-mono">#<?= $user->id ?></td>
                            <td class="px-6 py-4 font-semibold text-white"><?= sanitize($user->username ?? '') ?></td>
                            <td class="px-6 py-4 text-slate-300"><?= sanitize($user->email ?? '') ?></td>
                            <td class="px-6 py-4 text-dark-muted font-mono"><?= sanitize(substr($user->created_at ?? date('Y-m-d'), 0, 10)) ?></td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold <?= ($user->is_active ?? true) ? 'bg-emerald-500/15 text-emerald-400' : 'bg-rose-500/15 text-rose-400' ?>">
                                    <?= ($user->is_active ?? true) ? __('admin.common.active') : __('admin.common.inactive') ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="<?= route('admin.members') ?>" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-3.5 py-1.5 rounded-lg shadow-md shadow-brand-600/30 transition-all inline-block"><?= sanitize(__('admin.common.details')) ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-dark-muted">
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
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold <?= ($user->is_active ?? true) ? 'bg-emerald-500/15 text-emerald-400' : 'bg-rose-500/15 text-rose-400' ?>">
                            <?= ($user->is_active ?? true) ? __('admin.common.active') : __('admin.common.inactive') ?>
                        </span>
                    </div>
                    <div class="flex items-center justify-between pt-2 border-t border-dark-border/40">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-dark-muted">#<?= $user->id ?></span>
                        <a href="<?= route('admin.members') ?>" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-3.5 py-1.5 rounded-lg shadow-md shadow-brand-600/30 transition-all"><?= sanitize(__('admin.common.details')) ?></a>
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
