<?php

declare(strict_types=1);
?>
<div id="notification-drawer-backdrop" class="notification-drawer-backdrop" hidden></div>
<aside id="notification-drawer" class="notification-drawer" aria-hidden="true" role="dialog" aria-labelledby="notification-drawer-title"
       data-empty-title="<?= sanitize((string)__('notifications.center.title')) ?>"
       data-empty-desc="<?= sanitize((string)__('notifications.center.empty')) ?>"
       data-success-mark-all="<?= sanitize((string)__('notifications.all_marked_read')) ?>"
       data-endpoint-notifications="<?= sanitize(route('api.v1.get.notifications')) ?>"
       data-endpoint-mark-all="<?= sanitize(route('api.v1.post.notifications.mark_all_read')) ?>"
       data-endpoint-read="<?= sanitize(route('api.v1.post.notifications.id.read', ['id' => ':id'])) ?>">
    <div class="notification-drawer__header">
        <div class="notification-drawer__title-area">
            <h2 id="notification-drawer-title" class="notification-drawer__title">
                <?= sanitize((string)__('notifications.center.title')) ?>
            </h2>
            <span id="notification-drawer-count" class="notification-drawer__badge hidden">0</span>
        </div>
        <div class="notification-drawer__actions">
            <button type="button" id="notification-drawer-mark-all" class="notification-drawer__btn" title="<?= sanitize((string)__('notifications.center.mark_all_read')) ?>">
                <i class="fa-solid fa-check-double text-xs" aria-hidden="true"></i>
                <span><?= sanitize((string)__('notifications.center.mark_all_read')) ?></span>
            </button>
            <button type="button" id="notification-drawer-close" class="notification-drawer__btn notification-drawer__btn-close" aria-label="<?= sanitize((string)__('notifications.center.drawer_close')) ?>">
                <i class="fa-solid fa-xmark text-sm" aria-hidden="true"></i>
            </button>
        </div>
    </div>
    <div class="notification-drawer__filters">
        <button type="button" class="drawer-filter-btn is-active" data-filter="all">
            <?= sanitize((string)__('notifications.center.filter_all')) ?>
        </button>
        <button type="button" class="drawer-filter-btn" data-filter="unread">
            <?= sanitize((string)__('notifications.center.filter_unread')) ?>
        </button>
        <button type="button" class="drawer-filter-btn" data-filter="replies">
            <?= sanitize((string)__('notifications.center.filter_replies')) ?>
        </button>
        <button type="button" class="drawer-filter-btn" data-filter="mentions">
            <?= sanitize((string)__('notifications.center.filter_mentions')) ?>
        </button>
        <button type="button" class="drawer-filter-btn" data-filter="badges">
            <?= sanitize((string)__('notifications.center.filter_badges')) ?>
        </button>
        <button type="button" class="drawer-filter-btn" data-filter="system">
            <?= sanitize((string)__('notifications.center.filter_system')) ?>
        </button>
    </div>
    <div id="notification-drawer-items" class="notification-drawer__body" role="region" aria-live="polite">
    </div>
    <div class="notification-drawer__footer">
        <a href="<?= sanitize(route('notifications.index')) ?>" class="btn btn--secondary btn--sm w-full flex items-center justify-center gap-2">
            <span><?= sanitize((string)__('notifications.center.view_all')) ?></span>
            <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
        </a>
    </div>
</aside>
