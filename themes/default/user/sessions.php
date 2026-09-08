<?php

declare(strict_types=1);

$sessions = $sessions ?? [];
$csrfToken = \App\Http\Middlewares\CsrfMiddleware::getToken();
?>
<div class="space-y-6">
    <div class="flex items-center justify-between flex-wrap gap-4">
        <div>
            <h1 class="text-2xl font-bold text-white mb-1"><?= htmlspecialchars(__('sessions.title')) ?></h1>
        </div>
        <div>
            <button type="button"
                    class="btn btn--danger"
                    data-endpoint="<?= htmlspecialchars(route('user.sessions.destroy_others')) ?>"
                    data-method="POST"
                    data-csrf="<?= htmlspecialchars($csrfToken) ?>"
                    data-swal-confirm-yes="<?= htmlspecialchars(__('admin.common.confirm_yes')) ?>"
                    data-swal-confirm-no="<?= htmlspecialchars(__('admin.common.confirm_no')) ?>"
                    data-confirm="<?= htmlspecialchars(__('admin.common.confirm_bulk_title')) ?>">
                <i class="fa-solid fa-power-off mr-1"></i><?= htmlspecialchars(__('sessions.revoke_all_others')) ?>
            </button>
        </div>
    </div>

    <div class="card p-6">
        <?php if (empty($sessions)): ?>
            <div class="p-8 text-center text-muted text-sm">
                <?= htmlspecialchars(__('sessions.empty')) ?>
            </div>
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
                    <div class="p-4 rounded-xl bg-subtle border border-subtle flex flex-col sm:flex-row sm:items-center justify-between gap-4" id="session-<?= $sId ?>">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-white text-sm"><?= htmlspecialchars($deviceName) ?></span>
                                <?php if ($isCurrent): ?>
                                    <span class="badge badge--success text-[10px]"><?= htmlspecialchars(__('sessions.current_device')) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="flex items-center gap-3 text-xs text-muted font-mono">
                                <span><?= htmlspecialchars($ipAddress) ?></span>
                                <span>&bull;</span>
                                <span><?= htmlspecialchars($lastSeen) ?></span>
                            </div>
                        </div>

                        <?php if (!$isCurrent): ?>
                            <div>
                                <button type="button"
                                        class="btn btn--sm btn--outline text-danger"
                                        data-endpoint="<?= htmlspecialchars(route('user.sessions.destroy', ['id' => (string)$sId])) ?>"
                                        data-method="POST"
                                        data-csrf="<?= htmlspecialchars($csrfToken) ?>"
                                        data-swal-confirm-yes="<?= htmlspecialchars(__('admin.common.confirm_yes')) ?>"
                                        data-swal-confirm-no="<?= htmlspecialchars(__('admin.common.confirm_no')) ?>"
                                        data-confirm="<?= htmlspecialchars(__('sessions.revoke')) ?>">
                                    <i class="fa-solid fa-trash mr-1"></i><?= htmlspecialchars(__('sessions.revoke')) ?>
                                </button>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
