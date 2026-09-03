<?php

declare(strict_types=1);
?>
<div class="user-sessions-container">
    <div class="user-sessions-header">
        <h1 class="page-title"><?= htmlspecialchars(__('sessions.title')) ?></h1>
        <button type="button"
                class="btn btn-warning"
                data-endpoint="/user/sessions/destroy-others"
                data-method="POST"
                data-csrf="<?= htmlspecialchars(\App\Http\Middlewares\CsrfMiddleware::getToken(), ENT_QUOTES, 'UTF-8') ?>"
                data-swal-confirm-yes="<?= htmlspecialchars(__('admin.common.confirm_yes')) ?>"
                data-swal-confirm-no="<?= htmlspecialchars(__('admin.common.confirm_no')) ?>">
            <?= htmlspecialchars(__('sessions.revoke_all_others')) ?>
        </button>
    </div>

    <div class="sessions-list">
        <?php if (empty($sessions)): ?>
            <div class="empty-state">
                <p><?= htmlspecialchars(__('sessions.empty')) ?></p>
            </div>
        <?php else: ?>
            <?php foreach ($sessions as $session): ?>
                <div class="session-item <?= !empty($session['is_current']) ? 'current-session' : '' ?>" id="session-<?= (int)$session['id'] ?>">
                    <div class="session-info">
                        <span class="device-name"><?= htmlspecialchars($session['device_name']) ?></span>
                        <?php if (!empty($session['is_current'])): ?>
                            <span class="badge badge-success"><?= htmlspecialchars(__('sessions.current_device')) ?></span>
                        <?php endif; ?>
                        <span class="session-ip"><?= htmlspecialchars($session['ip_address']) ?></span>
                        <span class="session-time"><?= htmlspecialchars($session['last_seen_at']) ?></span>
                    </div>
                    <?php if (empty($session['is_current'])): ?>
                        <button type="button"
                                class="btn btn-sm btn-danger"
                                data-endpoint="/user/sessions/destroy/<?= (int)$session['id'] ?>"
                                data-method="POST"
                                data-csrf="<?= htmlspecialchars(\App\Http\Middlewares\CsrfMiddleware::getToken(), ENT_QUOTES, 'UTF-8') ?>"
                                data-swal-confirm-yes="<?= htmlspecialchars(__('admin.common.confirm_yes')) ?>"
                                data-swal-confirm-no="<?= htmlspecialchars(__('admin.common.confirm_no')) ?>">
                            <?= htmlspecialchars(__('sessions.revoke')) ?>
                        </button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
