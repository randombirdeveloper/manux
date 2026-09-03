<?php

declare(strict_types=1);
?>
<div class="notification-center-container">
    <div class="notification-center-header">
        <h1 class="page-title"><?= htmlspecialchars(__('notifications.center.title')) ?></h1>
        <div class="notification-center-actions">
            <div class="filter-group">
                <a href="/notifications?filter=all" class="filter-btn <?= ($filter ?? 'all') === 'all' ? 'active' : '' ?>">
                    <?= htmlspecialchars(__('notifications.center.filter_all')) ?>
                </a>
                <a href="/notifications?filter=unread" class="filter-btn <?= ($filter ?? '') === 'unread' ? 'active' : '' ?>">
                    <?= htmlspecialchars(__('notifications.center.filter_unread')) ?>
                    <?php if (!empty($unreadCount)): ?>
                        <span class="badge"><?= (int)$unreadCount ?></span>
                    <?php endif; ?>
                </a>
            </div>
            <?php if (!empty($unreadCount)): ?>
                <button type="button"
                        class="btn btn-secondary"
                        data-endpoint="/notifications/mark-all-read"
                        data-method="POST"
                        data-csrf="<?= htmlspecialchars(\App\Http\Middlewares\CsrfMiddleware::getToken(), ENT_QUOTES, 'UTF-8') ?>"
                        data-swal-confirm-yes="<?= htmlspecialchars(__('admin.common.confirm_yes')) ?>"
                        data-swal-confirm-no="<?= htmlspecialchars(__('admin.common.confirm_no')) ?>">
                    <?= htmlspecialchars(__('notifications.center.mark_all_read')) ?>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="notification-list">
        <?php if (empty($notifications)): ?>
            <div class="empty-state">
                <p><?= htmlspecialchars(__('notifications.center.empty')) ?></p>
            </div>
        <?php else: ?>
            <?php foreach ($notifications as $notification): ?>
                <div class="notification-item <?= empty($notification['is_read']) ? 'unread' : 'read' ?>" id="notification-<?= (int)$notification['id'] ?>">
                    <div class="notification-content">
                        <span class="notification-type"><?= htmlspecialchars($notification['type']) ?></span>
                        <div class="notification-body">
                            <?= htmlspecialchars(json_encode($notification['data'], JSON_UNESCAPED_UNICODE)) ?>
                        </div>
                        <span class="notification-time"><?= htmlspecialchars($notification['created_at']) ?></span>
                    </div>
                    <?php if (empty($notification['is_read'])): ?>
                        <button type="button"
                                class="btn btn-sm btn-outline"
                                data-endpoint="/notifications/mark-read/<?= (int)$notification['id'] ?>"
                                data-method="POST"
                                data-csrf="<?= htmlspecialchars(\App\Http\Middlewares\CsrfMiddleware::getToken(), ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars(__('notifications.mark_as_read')) ?>
                        </button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
