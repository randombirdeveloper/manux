<?php

declare(strict_types=1);

$notifications = $notifications ?? [];
$filterMode = (string)($filter ?? 'all');
$unread = (int)($unreadCount ?? 0);
$csrfToken = \App\Http\Middlewares\CsrfMiddleware::getToken();
?>
<div class="site-container py-6">
    <div class="flex items-center justify-between flex-wrap gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-white mb-1"><?= sanitize(__('notifications.center.title')) ?></h1>
        </div>
        <?php if ($unread > 0): ?>
            <div>
                <button type="button"
                        class="btn btn--outline btn--sm"
                        data-endpoint="<?= sanitize(route('notifications.mark_all_read')) ?>"
                        data-method="POST"
                        data-csrf="<?= sanitize($csrfToken) ?>"
                        data-confirm="<?= sanitize(__('notifications.center.mark_all_read')) ?>">
                    <i class="fa-solid fa-check-double mr-1.5"></i><?= sanitize(__('notifications.center.mark_all_read')) ?>
                </button>
            </div>
        <?php endif; ?>
    </div>

    <div class="tabs mb-4">
        <ul class="tabs-nav" role="tablist">
            <li class="tab-item">
                <a href="<?= sanitize(route('notifications.index') . '?filter=all') ?>" class="tab-link <?= $filterMode === 'all' ? 'tab-link--active' : '' ?>">
                    <i class="fa-solid fa-list text-xs"></i>
                    <span><?= sanitize(__('notifications.center.filter_all')) ?></span>
                </a>
            </li>
            <li class="tab-item">
                <a href="<?= sanitize(route('notifications.index') . '?filter=unread') ?>" class="tab-link <?= $filterMode === 'unread' ? 'tab-link--active' : '' ?>">
                    <i class="fa-solid fa-envelope text-xs"></i>
                    <span><?= sanitize(__('notifications.center.filter_unread')) ?></span>
                    <?php if ($unread > 0): ?>
                        <span class="badge badge--danger ml-1.5"><?= $unread ?></span>
                    <?php endif; ?>
                </a>
            </li>
        </ul>
    </div>

    <?php if (empty($notifications)): ?>
        <?= render_status_card([
            'variant' => 'info',
            'icon' => 'fa-regular fa-bell-slash',
            'title' => (string)__('notifications.center.title'),
            'message' => (string)__('notifications.center.empty'),
        ]) ?>
    <?php else: ?>
        <div class="notifications-container">
            <?php foreach ($notifications as $notification): ?>
                <?php
                $nId = (int)($notification['id'] ?? 0);
                $isRead = !empty($notification['is_read']);
                $type = (string)($notification['type'] ?? '');
                $createdAt = (string)($notification['created_at'] ?? '');
                $data = is_array($notification['data'] ?? null)
                    ? $notification['data']
                    : (json_decode((string)($notification['data'] ?? '{}'), true) ?? []);

                $actorName = (string)($data['user'] ?? ($data['username'] ?? ($data['actor_name'] ?? ($data['reactor_name'] ?? ''))));
                $threadTitle = (string)($data['thread'] ?? ($data['thread_title'] ?? ($data['title'] ?? '')));
                $badgeName = (string)($data['badge'] ?? ($data['badge_name'] ?? ''));
                $threadId = (int)($data['thread_id'] ?? 0);
                $postId = (int)($data['post_id'] ?? 0);

                $targetUrl = '';
                if ($threadId > 0) {
                    $threadTarget = !empty($data['thread_slug'])
                        ? ['id' => $threadId, 'slug' => $data['thread_slug'], 'title' => (string)($data['thread_title'] ?? '')]
                        : $threadId;
                    $targetUrl = thread_url($threadTarget, [], $postId > 0 ? 'post-' . $postId : null);
                } elseif (!empty($data['url'])) {
                    $targetUrl = (string)$data['url'];
                }

                $typeKey = strtolower(basename(str_replace('\\', '/', $type)));
                $iconClass = 'fa-bell';
                $message = '';

                switch ($typeKey) {
                    case 'new_reply':
                        $iconClass = 'fa-reply';
                        $message = __('notifications.new_reply', [
                            'user' => $actorName !== '' ? $actorName : __('components.forum.author'),
                            'thread' => $threadTitle !== '' ? $threadTitle : __('messages.threads'),
                        ]);
                        break;
                    case 'new_mention':
                        $iconClass = 'fa-at';
                        $message = __('notifications.new_mention', [
                            'user' => $actorName !== '' ? $actorName : __('components.forum.author'),
                            'thread' => $threadTitle !== '' ? $threadTitle : __('messages.threads'),
                        ]);
                        break;
                    case 'post_reaction':
                        $iconClass = 'fa-heart';
                        $message = __('notifications.post_reaction', [
                            'user' => $actorName !== '' ? $actorName : __('components.forum.author'),
                            'thread' => $threadTitle !== '' ? $threadTitle : __('messages.threads'),
                        ]);
                        break;
                    case 'badge_earned':
                        $iconClass = 'fa-award';
                        $message = __('notifications.badge_earned', [
                            'badge' => $badgeName !== '' ? $badgeName : 'Badge',
                        ]);
                        break;
                    case 'new_message':
                        $iconClass = 'fa-envelope';
                        $message = __('notifications.new_message', [
                            'user' => $actorName !== '' ? $actorName : __('components.forum.author'),
                        ]);
                        break;
                    case 'thread_locked':
                        $iconClass = 'fa-lock';
                        $message = __('notifications.thread_locked', [
                            'thread' => $threadTitle !== '' ? $threadTitle : __('messages.threads'),
                        ]);
                        break;
                    case 'subscription_update':
                        $iconClass = 'fa-rss';
                        $message = __('notifications.subscription_update', [
                            'thread' => $threadTitle !== '' ? $threadTitle : __('messages.threads'),
                        ]);
                        break;
                    case 'report_resolved':
                        $iconClass = 'fa-check';
                        $message = __('notifications.report_resolved', [
                            'item' => $threadTitle !== '' ? $threadTitle : __('messages.threads'),
                        ]);
                        break;
                    default:
                        $message = !empty($data['message'])
                            ? (string)$data['message']
                            : (string)__('notifications.system');
                        break;
                }
                ?>
                <div class="notification-item <?= $isRead ? '' : 'notification-item--unread' ?>" id="notification-<?= $nId ?>">
                    <div class="notification-icon-wrap">
                        <i class="fa-solid <?= $iconClass ?>"></i>
                    </div>
                    <div class="notification-body">
                        <?php if ($targetUrl !== ''): ?>
                            <a href="<?= sanitize($targetUrl) ?>" class="notification-title block">
                                <?= sanitize((string)$message) ?>
                            </a>
                        <?php else: ?>
                            <div class="notification-title">
                                <?= sanitize((string)$message) ?>
                            </div>
                        <?php endif; ?>
                        <div class="notification-time">
                            <?= sanitize($createdAt) ?>
                        </div>
                    </div>
                    <?php if (!$isRead): ?>
                        <div class="notification-actions">
                            <button type="button"
                                    class="btn btn--sm btn--ghost"
                                    data-endpoint="<?= sanitize(route('notifications.mark_read', ['id' => (string)$nId])) ?>"
                                    data-method="POST"
                                    data-csrf="<?= sanitize($csrfToken) ?>"
                                    title="<?= sanitize(__('notifications.mark_as_read')) ?>"
                                    aria-label="<?= sanitize(__('notifications.mark_as_read')) ?>">
                                <i class="fa-solid fa-check"></i>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
