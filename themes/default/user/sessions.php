<?php

declare(strict_types=1);

$sessions = $sessions ?? [];
$csrfToken = \App\Http\Middlewares\CsrfMiddleware::getToken();
?>
<div class="profile-content-wrap space-y-6">
    <div class="profile-content-header flex items-center justify-between flex-wrap gap-4 mb-4">
        <div>
            <h1 class="text-2xl font-bold text-color mb-1"><?= sanitize(__('sessions.title')) ?></h1>
            <p class="text-sm text-muted m-0"><?= sanitize(__('theme.profile_nav.security')) ?></p>
        </div>
        <div>
            <button type="button"
                    class="btn btn--danger btn--sm"
                    data-endpoint="<?= sanitize(route('user.sessions.destroy_others')) ?>"
                    data-method="POST"
                    data-csrf="<?= sanitize($csrfToken) ?>"
                    data-swal-confirm-yes="<?= sanitize(__('admin.common.confirm_yes')) ?>"
                    data-swal-confirm-no="<?= sanitize(__('admin.common.confirm_no')) ?>"
                    data-confirm="<?= sanitize(__('admin.common.confirm_bulk_title')) ?>">
                <i class="fa-solid fa-power-off mr-1.5"></i><?= sanitize(__('sessions.revoke_all_others')) ?>
            </button>
        </div>
    </div>

    <div class="card p-6 border rounded-xl">
        <?php if (empty($sessions)): ?>
            <?= render_status_card([
                'variant' => 'info',
                'icon' => 'fa-solid fa-shield-halved',
                'title' => (string)__('sessions.title'),
                'message' => (string)__('sessions.empty'),
            ]) ?>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($sessions as $session): ?>
                    <?php
                    $sId = (int)($session['id'] ?? 0);
                    $isCurrent = !empty($session['is_current']);
                    $deviceName = (string)($session['device_name'] ?? '');
                    $ipAddress = (string)($session['ip_address'] ?? '');
                    $lastSeen = (string)($session['last_seen_at'] ?? '');
                    ?>
                    <div class="p-4 rounded-xl border flex flex-col sm:flex-row sm:items-center justify-between gap-4 profile-item-card" id="session-<?= $sId ?>">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-color text-sm"><?= sanitize($deviceName) ?></span>
                                <?php if ($isCurrent): ?>
                                    <span class="badge badge--success text-[10px]"><?= sanitize(__('sessions.current_device')) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="flex items-center gap-3 text-xs text-muted font-mono">
                                <span><?= sanitize($ipAddress) ?></span>
                                <span>&bull;</span>
                                <span><?= sanitize($lastSeen) ?></span>
                            </div>
                        </div>

                        <?php if (!$isCurrent): ?>
                            <div>
                                <button type="button"
                                        class="btn btn--sm btn--outline text-danger hover:border-danger"
                                        data-endpoint="<?= sanitize(route('user.sessions.destroy', ['id' => (string)$sId])) ?>"
                                        data-method="POST"
                                        data-csrf="<?= sanitize($csrfToken) ?>"
                                        data-swal-confirm-yes="<?= sanitize(__('admin.common.confirm_yes')) ?>"
                                        data-swal-confirm-no="<?= sanitize(__('admin.common.confirm_no')) ?>"
                                        data-confirm="<?= sanitize(__('sessions.revoke')) ?>">
                                    <i class="fa-solid fa-trash mr-1.5"></i><?= sanitize(__('sessions.revoke')) ?>
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
