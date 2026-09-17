<?php

declare(strict_types=1);

?>

<div class="lg:col-span-2 bg-dark-surface border border-dark-border rounded-xl p-6 shadow-md">
    <div class="flex items-center justify-between mb-6">
        <div>
            <h3 class="text-base font-bold text-white m-0"><?= sanitize(__('admin.dashboard.recent_threads')) ?></h3>
            <p class="text-xs text-dark-muted m-0 mt-1"><?= sanitize(__('admin.dashboard.open_projects_subtitle')) ?></p>
        </div>
        <a href="<?= route('admin.topics') ?>" class="text-xs font-semibold text-brand-600 hover:text-brand-500 transition-colors"><?= sanitize(__('admin.dashboard.view_history')) ?></a>
    </div>

    <div class="space-y-4">
        <?php if (!empty($stats['recent_threads'])): ?>
            <?php foreach ($stats['recent_threads'] as $thread): ?>
                <?php $threadUrl = thread_url($thread); ?>
                <div class="flex items-center justify-between p-4 bg-dark-bg/50 rounded-xl border border-dark-border hover:border-brand-600/40 transition-all">
                    <div class="flex items-center gap-4 min-w-0">
                        <div class="w-10 h-10 rounded-lg bg-brand-600/15 text-brand-600 text-lg flex items-center justify-center flex-shrink-0">
                            <i class="fa-solid fa-comments"></i>
                        </div>
                        <div class="min-w-0">
                            <h4 class="text-sm font-semibold text-white m-0 truncate">
                                <a href="<?= sanitize($threadUrl) ?>" target="_blank" class="text-white hover:text-brand-400 transition-colors no-underline">
                                    <?= sanitize($thread->title ?? '') ?>
                                </a>
                            </h4>
                            <p class="text-xs text-dark-muted m-0 mt-0.5"><?= sanitize(substr($thread->created_at ?? date('Y-m-d H:i'), 0, 16)) ?></p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 flex-shrink-0">
                        <span class="px-2.5 py-1 rounded-full text-[10px] font-bold <?= ($thread->is_locked ?? false) ? 'bg-amber-500/15 text-amber-400' : 'bg-emerald-500/15 text-emerald-400' ?>">
                            <?= ($thread->is_locked ?? false) ? __('admin.common.locked') : __('admin.common.open') ?>
                        </span>
                        <a href="<?= sanitize($threadUrl) ?>" target="_blank" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-dark-bg hover:bg-dark-hover text-white border border-dark-border transition-all flex items-center gap-1.5 no-underline">
                            <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                            <span><?= sanitize(__('admin.common.view')) ?></span>
                        </a>
                        <a href="<?= route('admin.topics.edit', ['id' => $thread->id]) ?>" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-brand-600 hover:bg-brand-700 text-white transition-all shadow-sm shadow-brand-600/30 flex items-center gap-1.5 no-underline">
                            <i class="fa-solid fa-pen-to-square text-[10px]"></i>
                            <span><?= sanitize(__('admin.common.edit')) ?></span>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="p-6 text-center text-dark-muted bg-dark-bg/50 rounded-xl border border-dark-border">
                <?= sanitize(__('admin.common.no_records_found')) ?>
            </div>
        <?php endif; ?>
    </div>
</div>
