<?php

declare(strict_types=1);

?>

<div class="admin-panel admin-threads-panel">
    <div class="admin-panel__header">
        <div>
            <h3 class="admin-panel__title"><?= sanitize(__('admin.dashboard.recent_threads')) ?></h3>
            <p class="admin-panel__subtitle"><?= sanitize(__('admin.dashboard.open_projects_subtitle')) ?></p>
        </div>
        <a href="<?= route('admin.topics') ?>" class="admin-panel__link"><?= sanitize(__('admin.dashboard.view_history')) ?></a>
    </div>

    <div class="admin-threads-list">
        <?php if (!empty($stats['recent_threads'])): ?>
            <?php foreach ($stats['recent_threads'] as $thread): ?>
                <?php $threadUrl = thread_url($thread); ?>
                <div class="admin-thread-item">
                    <div class="admin-thread-item__main">
                        <div class="admin-thread-item__icon">
                            <i class="fa-solid fa-comments"></i>
                        </div>
                        <div class="admin-thread-item__content">
                            <h4 class="admin-thread-item__title">
                                <a href="<?= sanitize($threadUrl) ?>" target="_blank">
                                    <?= sanitize($thread->title ?? '') ?>
                                </a>
                            </h4>
                            <p class="admin-thread-item__meta"><?= sanitize(substr($thread->created_at ?? date('Y-m-d H:i'), 0, 16)) ?></p>
                        </div>
                    </div>
                    <div class="admin-thread-item__actions">
                        <span class="badge <?= ($thread->is_locked ?? false) ? 'badge-amber' : 'badge-emerald' ?>">
                            <?= ($thread->is_locked ?? false) ? __('admin.common.locked') : __('admin.common.open') ?>
                        </span>
                        <a href="<?= sanitize($threadUrl) ?>" target="_blank" class="admin-btn admin-btn--secondary">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                            <span><?= sanitize(__('admin.common.view')) ?></span>
                        </a>
                        <a href="<?= route('admin.topics.edit', ['id' => $thread->id]) ?>" class="admin-btn admin-btn--primary">
                            <i class="fa-solid fa-pen-to-square"></i>
                            <span><?= sanitize(__('admin.common.edit')) ?></span>
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="admin-empty-state">
                <p><?= sanitize(__('admin.common.no_records_found')) ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>
