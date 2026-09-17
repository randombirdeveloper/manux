<?php

declare(strict_types=1);

$user = $user ?? null;
$csrfToken = \App\Http\Middlewares\CsrfMiddleware::getToken();
$userId = (int)($user->id ?? (current_user_id() ?? 0));

$friends = $friends ?? [];
$pendingRequests = $pendingRequests ?? [];

if (empty($friends) && function_exists('app') && app()->has(\App\Domain\Repositories\UserFriendshipRepositoryInterface::class)) {
    try {
        $friendRepo = app(\App\Domain\Repositories\UserFriendshipRepositoryInterface::class);
        $friends = $friendRepo->getFriends($userId);
        $pendingRequests = $friendRepo->getPendingRequests($userId);
    } catch (\Throwable) {
    }
}
?>
<div class="profile-content-wrap space-y-8" id="profile-friends-settings">
    <div class="profile-content-header mb-4">
        <h1 class="text-2xl font-bold text-color mb-1"><?= sanitize(__('theme.profile_nav.friends')) ?></h1>
        <p class="text-sm text-muted m-0"><?= sanitize(__('theme.profile_nav.manage_account')) ?></p>
    </div>

    <?php if (!empty($pendingRequests)): ?>
        <div class="card p-6 border rounded-xl space-y-4" id="pending-friends-section">
            <div>
                <h2 class="text-lg font-bold text-color mb-1 flex items-center gap-2">
                    <i class="fa-solid fa-user-clock text-warning"></i>
                    <span><?= sanitize(__('theme.profile.pending_requests')) ?></span>
                    <span class="badge badge--warning text-xs"><?= count($pendingRequests) ?></span>
                </h2>
            </div>

            <div class="space-y-3" id="pending-requests-list">
                <?php foreach ($pendingRequests as $req): ?>
                    <?php
                    $reqId = (int)($req['id'] ?? ($req['user_id'] ?? 0));
                    $reqName = (string)($req['username'] ?? '');
                    $reqAvatar = (string)($req['avatar'] ?? '');
                    $reqAvatarUrl = $reqAvatar !== '' ? (\App\Core\UploadPathConfig::getAvatarUrl($reqAvatar) ?? $reqAvatar) : '';
                    $reqInitials = mb_strtoupper(mb_substr($reqName !== '' ? $reqName : 'U', 0, 2, 'UTF-8'), 'UTF-8');
                    ?>
                    <div class="p-4 rounded-xl border flex items-center justify-between gap-4 profile-item-card" id="pending-req-<?= $reqId ?>">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-full overflow-hidden flex-shrink-0 bg-base-300 flex items-center justify-center font-bold text-sm text-primary">
                                <?php if ($reqAvatarUrl !== ''): ?>
                                    <img src="<?= sanitize($reqAvatarUrl) ?>" alt="<?= sanitize($reqName) ?>" class="w-full h-full object-cover" />
                                <?php else: ?>
                                    <span><?= sanitize($reqInitials) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="min-w-0">
                                <a href="<?= sanitize(route('user.profile', ['username' => $reqName, 'id' => (string)$reqId])) ?>" class="font-bold text-sm text-color hover:text-primary transition truncate block">
                                    <?= sanitize($reqName) ?>
                                </a>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 flex-shrink-0">
                            <button type="button"
                                    class="btn btn--primary btn--sm"
                                    data-endpoint="<?= sanitize(route('api.v1.post.social.friend_accept', ['id' => (string)$reqId])) ?>"
                                    data-method="POST"
                                    data-csrf="<?= sanitize($csrfToken) ?>"
                                    data-action="friend-accept"
                                    data-user-id="<?= $reqId ?>">
                                <i class="fa-solid fa-check mr-1"></i><?= sanitize(__('members.accept')) ?>
                            </button>
                            <button type="button"
                                    class="btn btn--outline btn--sm text-danger hover:border-danger"
                                    data-endpoint="<?= sanitize(route('api.v1.post.social.friend_reject', ['id' => (string)$reqId])) ?>"
                                    data-method="POST"
                                    data-csrf="<?= sanitize($csrfToken) ?>"
                                    data-action="friend-reject"
                                    data-user-id="<?= $reqId ?>">
                                <i class="fa-solid fa-xmark mr-1"></i><?= sanitize(__('members.reject')) ?>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="card p-6 border rounded-xl space-y-4">
        <div>
            <h2 class="text-lg font-bold text-color mb-1 flex items-center gap-2">
                <i class="fa-solid fa-user-group text-primary"></i>
                <span><?= sanitize(__('theme.profile.friends')) ?></span>
                <span class="badge badge--primary text-xs" id="friends-count-badge"><?= count($friends) ?></span>
            </h2>
        </div>

        <?php if (empty($friends)): ?>
            <div id="friends-empty-state">
                <?= render_status_card([
                    'variant' => 'info',
                    'icon' => 'fa-solid fa-user-group',
                    'title' => (string)__('theme.profile.friends'),
                    'message' => (string)__('members.no_friends'),
                ]) ?>
            </div>
            <div class="space-y-3 hidden" id="friends-list-container"></div>
        <?php else: ?>
            <div class="space-y-3" id="friends-list-container">
                <?php foreach ($friends as $friend): ?>
                    <?php
                    $fId = (int)($friend['id'] ?? ($friend['user_id'] ?? 0));
                    $fName = (string)($friend['username'] ?? '');
                    $fAvatar = (string)($friend['avatar'] ?? '');
                    $fAvatarUrl = $fAvatar !== '' ? (\App\Core\UploadPathConfig::getAvatarUrl($fAvatar) ?? $fAvatar) : '';
                    $fInitials = mb_strtoupper(mb_substr($fName !== '' ? $fName : 'U', 0, 2, 'UTF-8'), 'UTF-8');
                    $fTitle = (string)($friend['custom_title'] ?? '');
                    ?>
                    <div class="p-4 rounded-xl border flex items-center justify-between gap-4 profile-item-card" id="friend-item-<?= $fId ?>">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-full overflow-hidden flex-shrink-0 bg-base-300 flex items-center justify-center font-bold text-sm text-primary">
                                <?php if ($fAvatarUrl !== ''): ?>
                                    <img src="<?= sanitize($fAvatarUrl) ?>" alt="<?= sanitize($fName) ?>" class="w-full h-full object-cover" />
                                <?php else: ?>
                                    <span><?= sanitize($fInitials) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="min-w-0">
                                <a href="<?= sanitize(route('user.profile', ['username' => $fName, 'id' => (string)$fId])) ?>" class="font-bold text-sm text-color hover:text-primary transition truncate block">
                                    <?= sanitize($fName) ?>
                                </a>
                                <?php if ($fTitle !== ''): ?>
                                    <span class="text-xs text-muted block truncate"><?= sanitize($fTitle) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 flex-shrink-0">
                            <button type="button"
                                    class="btn btn--outline btn--sm text-danger hover:border-danger"
                                    data-endpoint="<?= sanitize(route('api.v1.post.social.friend_remove', ['id' => (string)$fId])) ?>"
                                    data-method="POST"
                                    data-csrf="<?= sanitize($csrfToken) ?>"
                                    data-action="friend-remove"
                                    data-user-id="<?= $fId ?>"
                                    data-swal-confirm-yes="<?= sanitize(__('admin.common.confirm_yes')) ?>"
                                    data-swal-confirm-no="<?= sanitize(__('admin.common.confirm_no')) ?>"
                                    data-confirm="<?= sanitize(__('theme.profile.friend_remove')) ?>">
                                <i class="fa-solid fa-user-minus mr-1"></i><?= sanitize(__('members.remove')) ?>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>
