<?php

declare(strict_types=1);

use App\Domain\Entities\Role;
use App\Domain\Entities\UserPrivacySetting;

\App\View\Theme\StyleLoader::getInstance()->enqueueProfile();
\App\View\Theme\StyleLoader::getInstance()->enqueue('profile_social_js');
\App\View\Theme\StyleLoader::getInstance()->enqueue('profile_js');

$user = $user ?? null;
$currentUserId = (int)(current_user_id() ?? 0);
$userId = (int)($user->id ?? 0);
$isSelf = $currentUserId > 0 && $currentUserId === $userId;

$uName = (string)($user->username ?? ($_SESSION['username'] ?? __('components.forum.author')));
$uEmail = (string)($user->email ?? '');
$uRoleId = (int)($user->role_id ?? 5);
$uRole = (string)($user->role ?? ($user->role_name ?? __('components.navbar.members')));
$uRep = (int)($user->reputation ?? ($_SESSION['reputation'] ?? 0));
$uAvatar = (string)($user->avatar ?? '');
$uJoined = (string)($user->created_at ?? '');
$uCustomTitle = (string)($user->custom_title ?? '');
$uSignature = (string)($user->signature ?? '');
$uPostCount = (int)($user->post_count ?? 0);
$initials = mb_strtoupper(mb_substr($uName !== '' ? $uName : 'M', 0, 2, 'UTF-8'), 'UTF-8');

$badgeClass = 'badge--primary';
if (current_user_has_capability(\App\Domain\Enums\SystemCapability::ADMIN_ACCESS, $userId) || current_user_has_capability(\App\Domain\Enums\SystemCapability::ROOT, $userId)) {
    $badgeClass = 'badge--danger';
} elseif (current_user_has_capability(\App\Domain\Enums\SystemCapability::MODERATE_ALL, $userId)) {
    $badgeClass = 'badge--warning';
}

$userThreads = is_array($threads ?? null) ? $threads : [];
$userPosts = is_array($posts ?? null) ? $posts : [];
$userFollowers = is_array($followers ?? null) ? $followers : [];
$userFriends = is_array($friends ?? null) ? $friends : [];
$userVisitors = is_array($visitors ?? null) ? $visitors : [];
$followerCount = (int)($followerCount ?? 0);
$followingCount = (int)($followingCount ?? 0);
$friendCount = (int)($friendCount ?? 0);
$visitorCount = (int)($visitorCount ?? 0);
$canViewFriends = (bool)($canViewFriends ?? true);
$canViewBirthday = (bool)($canViewBirthday ?? true);
$canSendDm = (bool)($canSendDm ?? true);
$isFriend = (bool)($isFriend ?? false);
$isFollowing = (bool)($isFollowing ?? false);
$showVisitorsTab = (bool)($showVisitorsTab ?? true);
$birthdayFormatted = (string)($birthdayFormatted ?? '');
$pendingRequests = is_array($pendingRequests ?? null) ? $pendingRequests : [];
$outgoingRequest = $outgoingRequest ?? null;
$incomingRequest = $incomingRequest ?? null;
$privacy = $privacy ?? new UserPrivacySetting();
$coverPresets = is_array($coverPresets ?? null) ? $coverPresets : \App\Services\ProfileGradientPresets::all();
$bannerPresets = is_array($bannerPresets ?? null) ? $bannerPresets : \App\Domain\Enums\BannerSplashPreset::allPresets();
$canUploadCover = (bool)($canUploadCover ?? (($user !== null && $user->role_id !== null) ? app(\App\Auth\RbacEngine::class)->roleHasPermission((int)$user->role_id, 'profile.upload_cover') : false));
$coverType = (string)($coverType ?? ($user->cover_type ?? 'gradient'));
$coverGradient = (string)($coverGradient ?? ($user->cover_gradient ?? 'sunset_blaze'));
$coverImage = (string)($coverImage ?? ($user->cover_image ?? ''));
$coverUrl = (string)($coverUrl ?? (\App\Core\UploadPathConfig::getCoverUrl($user->cover_image ?? null) ?? ''));
$avatarUrl = (string)($avatarUrl ?? (\App\Core\UploadPathConfig::getAvatarUrl($user->avatar ?? null) ?? ''));
if ($avatarUrl !== '') {
    $uAvatar = $avatarUrl;
}
$userAvatarRaw = (string)($user->avatar ?? '');
$canUploadAvatar = (bool)($canUploadAvatar ?? (($user !== null && $user->role_id !== null) ? app(\App\Auth\RbacEngine::class)->roleHasPermission((int)$user->role_id, 'profile.upload_avatar') : false));
$allAvatars = \App\Domain\Enums\AvatarPreset::allPresets();
$activePresetAvatarName = '';
if (str_starts_with($userAvatarRaw, 'preset:')) {
    $activeSlug = substr($userAvatarRaw, 7);
    $activePresetAvatarName = (string)($allAvatars[$activeSlug]['name'] ?? '');
}
$csrfToken = \App\Http\Middlewares\CsrfMiddleware::getToken();

$canModerate = (bool)($canModerate ?? false);
$canWarn = (bool)($canWarn ?? false);
$canBan = (bool)($canBan ?? false);
$canChangeRole = (bool)($canChangeRole ?? false);
$targetActiveBan = $targetActiveBan ?? null;
$targetWarningPoints = (int)($targetWarningPoints ?? 0);
$hasActiveBan = $targetActiveBan !== null && (is_object($targetActiveBan) ? $targetActiveBan->isActive() : false);

if ($canModerate && !$isSelf) {
    \App\View\Theme\StyleLoader::getInstance()->enqueue('profile_moderation_js');
}
?>
<div class="site-container py-6">
    <?php load_partial('profile/hero-header', get_defined_vars()); ?>

    <?php if ($isSelf): ?>
        <?php load_partial('avatar-picker-modal', get_defined_vars()); ?>
        <?php load_partial('profile/cover-picker', get_defined_vars()); ?>
    <?php endif; ?>

    <?php load_partial('profile/stats-ribbon', get_defined_vars()); ?>
    <?php load_partial('profile/tabs-container', get_defined_vars()); ?>
</div>

<?php if ($canModerate && !$isSelf): ?>
    <?php load_partial('user/partials/profile-moderation-modals', get_defined_vars()); ?>
<?php endif; ?>
