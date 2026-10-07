<?php

declare(strict_types=1);

$user = $user ?? null;
$currentUserId = (int)(current_user_id() ?? ($_SESSION['user_id'] ?? 0));

$username = '';
$avatar = '';
$role = '';
$userRoleId = 0;

if (is_object($user)) {
    $username = (string)($user->username ?? '');
    $avatar = (string)($user->avatar ?? '');
    $role = (string)($user->role ?? ($user->role_name ?? ''));
    $userRoleId = (int)($user->role_id ?? 0);
} elseif (is_array($user)) {
    $username = (string)($user['username'] ?? '');
    $avatar = (string)($user['avatar'] ?? '');
    $role = (string)($user['role'] ?? ($user['role_name'] ?? ''));
    $userRoleId = (int)($user['role_id'] ?? 0);
}

if ($username === '') {
    $username = (string)($_SESSION['username'] ?? ($_SESSION['user']['username'] ?? __('components.forum.author')));
}
if ($avatar === '') {
    $avatar = (string)($_SESSION['avatar'] ?? ($_SESSION['user']['avatar'] ?? ''));
}
if ($role === '') {
    $role = (string)($_SESSION['role'] ?? ($_SESSION['user']['role'] ?? __('components.navbar.members')));
}

$initials = mb_strtoupper(mb_substr($username !== '' ? $username : 'M', 0, 2, 'UTF-8'), 'UTF-8');
$activeTab = (string)($activeTab ?? ($activeProfileNav ?? 'general'));

$totalBookmarks = isset($bookmarkCount) ? (int)$bookmarkCount : (isset($total) && $activeTab === 'bookmarks' ? (int)$total : null);
$totalSubscriptions = isset($subscriptionCount) ? (int)$subscriptionCount : (isset($total) && $activeTab === 'subscriptions' ? (int)$total : null);
$totalPendingFriends = isset($pendingFriendCount) ? (int)$pendingFriendCount : null;

$avatarUrl = $avatar !== '' ? (\App\Core\UploadPathConfig::getAvatarUrl($avatar) ?? $avatar) : '';
$publicProfileUrl = route('user.profile', ['username' => $username, 'id' => (string)$currentUserId]);

$generalUrl = route('user.settings.general');
$appearanceUrl = route('user.settings.appearance');
$securityUrl = route('user.settings.security');
$privacyUrl = route('user.settings.privacy');
$preferencesUrl = route('user.settings.preferences');
$friendsUrl = route('user.settings.friends');
$subscriptionsUrl = route('subscriptions.index');
$bookmarksUrl = route('bookmarks.index');
$sessionsUrl = route('user.sessions.index');

$isAdmin = current_user_has_capability(\App\Domain\Enums\SystemCapability::ADMIN_ACCESS, $currentUserId)
    || current_user_has_capability(\App\Domain\Enums\SystemCapability::ROOT, $currentUserId);
$isModerator = current_user_has_capability(\App\Domain\Enums\SystemCapability::MODERATE_ALL, $currentUserId);

$badgeClass = 'badge--primary';
if ($isAdmin) {
    $badgeClass = 'badge--danger';
} elseif ($isModerator) {
    $badgeClass = 'badge--warning';
}
?>
<aside class="profile-sidebar" aria-label="<?= sanitize((string)__('theme.profile_nav.title')) ?>">
    <div class="profile-sidebar__card">
        <div class="profile-sidebar__header">
            <div class="profile-sidebar__avatar-wrap">
                <?php if ($avatarUrl !== ''): ?>
                    <img src="<?= sanitize($avatarUrl) ?>" alt="<?= sanitize($username) ?>" class="profile-sidebar__avatar" />
                <?php else: ?>
                    <div class="profile-sidebar__avatar-fallback"><?= sanitize($initials) ?></div>
                <?php endif; ?>
            </div>
            <div class="profile-sidebar__user-info">
                <h2 class="profile-sidebar__name"><?= sanitize($username) ?></h2>
                <span class="badge <?= $badgeClass ?> profile-sidebar__role"><?= sanitize($role) ?></span>
            </div>
        </div>

        <div class="profile-sidebar__action">
            <a href="<?= sanitize($publicProfileUrl) ?>" class="btn btn--outline btn--sm w-full profile-sidebar__view-btn">
                <i class="fa-solid fa-arrow-up-right-from-square text-xs mr-1.5"></i>
                <span><?= sanitize((string)__('theme.profile_nav.view_public_profile')) ?></span>
            </a>
        </div>

        <nav class="profile-sidebar__nav" aria-label="<?= sanitize((string)__('theme.profile_nav.title')) ?>">
            <a href="<?= sanitize($generalUrl) ?>"
               class="profile-sidebar__link <?= $activeTab === 'general' ? 'is-active' : '' ?>"
               <?= $activeTab === 'general' ? 'aria-current="page"' : '' ?>>
                <i class="fa-solid fa-user-gear profile-sidebar__icon"></i>
                <span class="profile-sidebar__label"><?= sanitize((string)__('theme.profile_nav.general_info')) ?></span>
            </a>

            <a href="<?= sanitize($appearanceUrl) ?>"
               class="profile-sidebar__link <?= $activeTab === 'appearance' ? 'is-active' : '' ?>"
               <?= $activeTab === 'appearance' ? 'aria-current="page"' : '' ?>>
                <i class="fa-solid fa-wand-magic-sparkles profile-sidebar__icon"></i>
                <span class="profile-sidebar__label"><?= sanitize((string)__('theme.profile_nav.appearance')) ?></span>
            </a>

            <a href="<?= sanitize($securityUrl) ?>"
               class="profile-sidebar__link <?= $activeTab === 'security' ? 'is-active' : '' ?>"
               <?= $activeTab === 'security' ? 'aria-current="page"' : '' ?>>
                <i class="fa-solid fa-shield-halved profile-sidebar__icon"></i>
                <span class="profile-sidebar__label"><?= sanitize((string)__('theme.profile_nav.security')) ?></span>
            </a>

            <a href="<?= sanitize($privacyUrl) ?>"
               class="profile-sidebar__link <?= $activeTab === 'privacy' ? 'is-active' : '' ?>"
               <?= $activeTab === 'privacy' ? 'aria-current="page"' : '' ?>>
                <i class="fa-solid fa-user-shield profile-sidebar__icon"></i>
                <span class="profile-sidebar__label"><?= sanitize((string)__('theme.profile_nav.privacy')) ?></span>
            </a>

            <a href="<?= sanitize($preferencesUrl) ?>"
               class="profile-sidebar__link <?= $activeTab === 'preferences' ? 'is-active' : '' ?>"
               <?= $activeTab === 'preferences' ? 'aria-current="page"' : '' ?>>
                <i class="fa-solid fa-sliders profile-sidebar__icon"></i>
                <span class="profile-sidebar__label"><?= sanitize((string)__('theme.profile_nav.preferences')) ?></span>
            </a>

            <a href="<?= sanitize($friendsUrl) ?>"
               class="profile-sidebar__link <?= $activeTab === 'friends' ? 'is-active' : '' ?>"
               <?= $activeTab === 'friends' ? 'aria-current="page"' : '' ?>>
                <i class="fa-solid fa-user-group profile-sidebar__icon"></i>
                <span class="profile-sidebar__label"><?= sanitize((string)__('theme.profile_nav.friends')) ?></span>
                <?php if ($totalPendingFriends !== null && $totalPendingFriends > 0): ?>
                    <span class="badge badge--warning ml-auto text-[11px]" data-pending-friend-count><?= $totalPendingFriends ?></span>
                <?php endif; ?>
            </a>

            <a href="<?= sanitize($subscriptionsUrl) ?>"
               class="profile-sidebar__link <?= $activeTab === 'subscriptions' ? 'is-active' : '' ?>"
               <?= $activeTab === 'subscriptions' ? 'aria-current="page"' : '' ?>>
                <i class="fa-solid fa-bell profile-sidebar__icon"></i>
                <span class="profile-sidebar__label"><?= sanitize((string)__('theme.profile_nav.subscriptions')) ?></span>
                <?php if ($totalSubscriptions !== null && $totalSubscriptions > 0): ?>
                    <span class="badge badge--primary ml-auto text-[11px]" data-subscription-count><?= $totalSubscriptions ?></span>
                <?php endif; ?>
            </a>

            <a href="<?= sanitize($bookmarksUrl) ?>"
               class="profile-sidebar__link <?= $activeTab === 'bookmarks' ? 'is-active' : '' ?>"
               <?= $activeTab === 'bookmarks' ? 'aria-current="page"' : '' ?>>
                <i class="fa-solid fa-bookmark profile-sidebar__icon"></i>
                <span class="profile-sidebar__label"><?= sanitize((string)__('theme.profile_nav.bookmarks')) ?></span>
                <?php if ($totalBookmarks !== null && $totalBookmarks > 0): ?>
                    <span class="badge badge--primary ml-auto text-[11px]" data-bookmark-count><?= $totalBookmarks ?></span>
                <?php endif; ?>
            </a>

            <a href="<?= sanitize($sessionsUrl) ?>"
               class="profile-sidebar__link <?= $activeTab === 'sessions' ? 'is-active' : '' ?>"
               <?= $activeTab === 'sessions' ? 'aria-current="page"' : '' ?>>
                <i class="fa-solid fa-desktop profile-sidebar__icon"></i>
                <span class="profile-sidebar__label"><?= sanitize((string)__('theme.profile_nav.sessions')) ?></span>
            </a>
        </nav>
    </div>
</aside>
