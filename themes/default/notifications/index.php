<?php

declare(strict_types=1);

$notifications = $notifications ?? [];
$filterMode = (string)($filter ?? 'all');
$unread = (int)($unreadCount ?? 0);
$csrfToken = \App\Http\Middlewares\CsrfMiddleware::getToken();
?>
<div class="space-y-6">
    <div class="flex items-center justify-between flex-wrap gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white mb-1"><?= htmlspecialchars(__('notifications.center.title')) ?></h1>
        </div>
        <div class="flex items-center gap-3">
            <div class="flex items-center gap-1 bg-subtle p-1 rounded-xl border border-subtle">
                <a href="<?= htmlspecialchars(route('notifications.index') . '?filter=all') ?>" class="btn btn--sm <?= $filterMode === 'all' ? 'btn--primary' : 'btn--ghost' ?>">
                    <?= htmlspecialchars(__('notifications.center.filter_all')) ?>
                </a>
                <a href="<?= htmlspecialchars(route('notifications.index') . '?filter=unread') ?>" class="btn btn--sm <?= $filterMode === 'unread' ? 'btn--primary' : 'btn--ghost' ?>">
                    <?= htmlspecialchars(__('notifications.center.filter_unread')) ?>
                    <?php if ($unread > 0): ?>
                        <span class="badge badge--danger text-[10px] py-0 px-1 ml-1"><?= $unread ?></span>
                    <?php endif; ?>
                </a>
            </div>

            <?php if ($unread > 0): ?>
                <button type="button"
                        class="btn btn--outline btn--sm"
                        data-endpoint="<?= htmlspecialchars(route('notifications.mark_all_read')) ?>"
                        data-method="POST"
                        data-csrf="<?= htmlspecialchars($csrfToken) ?>"
                        data-swal-confirm-yes="<?= htmlspecialchars(__('admin.common.confirm_yes')) ?>"
                        data-swal-confirm-no="<?= htmlspecialchars(__('admin.common.confirm_no')) ?>"
                        data-confirm="<?= htmlspecialchars(__('notifications.center.mark_all_read')) ?>">
                    <i class="fa-solid fa-check-double mr-1"></i><?= htmlspecialchars(__('notifications.center.mark_all_read')) ?>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="card p-6">
        <?php if (empty($notifications)): ?>
            <div class="p-8 text-center text-muted text-sm">
                <?= htmlspecialchars(__('notifications.center.empty')) ?>
            </div>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($notifications as $notification): ?>
                    <?php
                    $nId = (int)($notification['id'] ?? 0);
                    $isRead = !empty($notification['is_read']);
                    $type = (string)($notification['type'] ?? '');
                    $createdAt = (string)($notification['created_at'] ?? '');
                    $data = $notification['data'] ?? [];
                    $payloadStr = is_array($data) ? json_encode($data, JSON_UNESCAPED_UNICODE) : (string)$data;
                    ?>
                    <div class="p-4 rounded-xl border flex flex-col sm:flex-row sm:items-center justify-between gap-4 <?= $isRead ? 'bg-subtle border-subtle opacity-75' : 'bg-surface border-subtle shadow-md' ?>" id="notification-<?= $nId ?>">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="badge badge--primary text-[10px] uppercase font-bold"><?= htmlspecialchars($type) ?></span>
                                <span class="text-xs text-muted font-mono"><?= htmlspecialchars($createdAt) ?></span>
                            </div>
                            <div class="text-xs text-white leading-relaxed">
                                <?= htmlspecialchars((string)$payloadStr) ?>
                            </div>
                        </div>

                        <?php if (!$isRead): ?>
                            <div>
                                <button type="button"
                                        class="btn btn--sm btn--primary"
                                        data-endpoint="<?= htmlspecialchars(route('notifications.mark_read', ['id' => (string)$nId])) ?>"
                                        data-method="POST"
                                        data-csrf="<?= htmlspecialchars($csrfToken) ?>">
                                    <i class="fa-solid fa-check mr-1"></i><?= htmlspecialchars(__('notifications.mark_as_read')) ?>
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
