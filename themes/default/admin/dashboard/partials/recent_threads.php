<?php

declare(strict_types=1);

?>

<div class="lg:col-span-2 bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h3 class="text-base font-bold text-white m-0"><?= htmlspecialchars(__('admin.dashboard.recent_threads'), ENT_QUOTES, 'UTF-8') ?></h3>
            <p class="text-xs text-dark-muted m-0 mt-1"><?= htmlspecialchars(__('admin.dashboard.open_projects_subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
        </div>
        <a href="<?= route('admin.topics') ?>" class="text-xs font-semibold text-brand-600 hover:text-brand-500 transition-colors"><?= htmlspecialchars(__('admin.dashboard.view_history'), ENT_QUOTES, 'UTF-8') ?></a>
    </div>

    <div class="space-y-4">
        <?php if (!empty($stats['recent_threads'])): ?>
            <?php foreach ($stats['recent_threads'] as $thread): ?>
                <div class="flex items-center justify-between p-4 bg-dark-bg/50 rounded-xl border border-dark-border hover:border-brand-600/40 transition-all">
                    <div class="flex items-center gap-4">
                        <div class="w-10 h-10 rounded-lg bg-brand-600/15 text-brand-600 text-lg flex items-center justify-center flex-shrink-0">
                            <i class="fa-solid fa-comments"></i>
                        </div>
                        <div>
                            <h4 class="text-sm font-semibold text-white m-0"><?= htmlspecialchars($thread->title ?? '') ?></h4>
                            <p class="text-xs text-dark-muted m-0 mt-0.5"><?= htmlspecialchars(substr($thread->created_at ?? date('Y-m-d H:i'), 0, 16)) ?></p>
                        </div>
                    </div>
                    <div class="text-right">
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold <?= ($thread->is_locked ?? false) ? 'bg-amber-500/15 text-amber-400' : 'bg-emerald-500/15 text-emerald-400' ?>">
                            <?= ($thread->is_locked ?? false) ? __('admin.common.locked') : __('admin.common.open') ?>
                        </span>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="p-6 text-center text-dark-muted bg-dark-bg/50 rounded-xl border border-dark-border">
                <?= htmlspecialchars(__('admin.common.no_records_found'), ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>
    </div>
</div>
