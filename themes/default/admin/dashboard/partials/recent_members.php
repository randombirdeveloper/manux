<?php

declare(strict_types=1);

?>

<div class="bg-dark-surface border border-dark-border rounded-xl overflow-hidden shadow-md">
    <div class="px-6 py-4 border-b border-dark-border flex items-center justify-between">
        <h3 class="text-base font-bold text-white m-0 flex items-center gap-2">
            <i class="fa-solid fa-users text-brand-600"></i>
            <span><?= htmlspecialchars(__('admin.dashboard.recent_members'), ENT_QUOTES, 'UTF-8') ?></span>
        </h3>
        <a href="<?= route('admin.members') ?>" class="text-xs font-semibold text-brand-600 hover:text-brand-500 transition-colors"><?= htmlspecialchars(__('admin.dashboard.show_all'), ENT_QUOTES, 'UTF-8') ?></a>
    </div>

    
    <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-xs">
            <thead class="bg-dark-bg/80 text-dark-muted uppercase tracking-wider font-semibold border-b border-dark-border">
                <tr>
                    <th class="px-6 py-3"><?= htmlspecialchars(__('admin.common.id'), ENT_QUOTES, 'UTF-8') ?></th>
                    <th class="px-6 py-3"><?= htmlspecialchars(__('admin.common.user'), ENT_QUOTES, 'UTF-8') ?></th>
                    <th class="px-6 py-3"><?= htmlspecialchars(__('admin.modules.members.email'), ENT_QUOTES, 'UTF-8') ?></th>
                    <th class="px-6 py-3"><?= htmlspecialchars(__('admin.common.date'), ENT_QUOTES, 'UTF-8') ?></th>
                    <th class="px-6 py-3"><?= htmlspecialchars(__('admin.common.status'), ENT_QUOTES, 'UTF-8') ?></th>
                    <th class="px-6 py-3 text-right"><?= htmlspecialchars(__('admin.common.actions'), ENT_QUOTES, 'UTF-8') ?></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-dark-border">
                <?php if (!empty($stats['recent_users'])): ?>
                    <?php foreach ($stats['recent_users'] as $user): ?>
                        <tr class="hover:bg-dark-hover/50 transition-colors">
                            <td class="px-6 py-4 text-dark-muted font-mono">#<?= $user->id ?></td>
                            <td class="px-6 py-4 font-semibold text-white"><?= htmlspecialchars($user->username ?? '') ?></td>
                            <td class="px-6 py-4 text-slate-300"><?= htmlspecialchars($user->email ?? '') ?></td>
                            <td class="px-6 py-4 text-dark-muted font-mono"><?= htmlspecialchars(substr($user->created_at ?? date('Y-m-d'), 0, 10)) ?></td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold <?= ($user->is_active ?? true) ? 'bg-emerald-500/15 text-emerald-400' : 'bg-rose-500/15 text-rose-400' ?>">
                                    <?= ($user->is_active ?? true) ? __('admin.common.active') : __('admin.common.inactive') ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <a href="<?= route('admin.members') ?>" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-3.5 py-1.5 rounded-lg shadow-md shadow-brand-600/30 transition-all inline-block"><?= htmlspecialchars(__('admin.common.details'), ENT_QUOTES, 'UTF-8') ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-dark-muted">
                            <?= htmlspecialchars(__('admin.common.no_records_found'), ENT_QUOTES, 'UTF-8') ?>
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
                        <span class="text-[11px] font-bold uppercase tracking-wider text-dark-muted"><?= htmlspecialchars(__('admin.common.user'), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="font-bold text-white"><?= htmlspecialchars($user->username ?? '') ?></span>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-dark-muted"><?= htmlspecialchars(__('admin.common.date'), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="text-slate-300"><?= htmlspecialchars(substr($user->created_at ?? date('Y-m-d'), 0, 10)) ?></span>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-dark-muted"><?= htmlspecialchars(__('admin.common.status'), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold <?= ($user->is_active ?? true) ? 'bg-emerald-500/15 text-emerald-400' : 'bg-rose-500/15 text-rose-400' ?>">
                            <?= ($user->is_active ?? true) ? __('admin.common.active') : __('admin.common.inactive') ?>
                        </span>
                    </div>
                    <div class="flex items-center justify-between pt-2 border-t border-dark-border/40">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-dark-muted">#<?= $user->id ?></span>
                        <a href="<?= route('admin.members') ?>" class="bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-3.5 py-1.5 rounded-lg shadow-md shadow-brand-600/30 transition-all"><?= htmlspecialchars(__('admin.common.details'), ENT_QUOTES, 'UTF-8') ?></a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="p-4 text-center text-dark-muted">
                <?= htmlspecialchars(__('admin.common.no_records_found'), ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>
    </div>
</div>
