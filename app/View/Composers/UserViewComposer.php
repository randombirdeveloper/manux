<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Auth\RbacEngine;
use App\Core\Container;
use App\Domain\Entities\UserPrivacySetting;
use App\Domain\Enums\AvatarPreset;
use App\Domain\Enums\BannerSplashPreset;
use App\Domain\Repositories\UserPrivacySettingRepositoryInterface;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Services\ProfileGradientPresets;

final class UserViewComposer
{
    public static function compose(string $key, array $data): array
    {
        return match ($key) {
            'user/partials/profile-moderation-modals' => self::composeModerationModals($data),
            'user/settings/privacy' => self::composePrivacySettings($data),
            'user/profile',
            'partials/profile/tabs-container',
            'user/partials/tabs/tab-posts',
            'user/partials/tabs/tab-threads' => self::composeUserProfile($data),
            'partials/profile-sidebar' => self::composeProfileSidebar($data),
            'user/settings/appearance' => self::composeAppearanceSettings($data),
            default => $data,
        };
    }

    private static function composeModerationModals(array $data): array
    {
        $categories = $data['categories'] ?? [];
        if (empty($categories)) {
            $container = Container::getInstance();
            if ($container !== null) {
                try {
                    if ($container->has(CategoryRepositoryInterface::class)) {
                        $categories = $container->get(CategoryRepositoryInterface::class)->findAll();
                    }
                } catch (\Throwable) {
                    $categories = [];
                }
            }
        }
        $data['categories'] = $categories;
        return $data;
    }

    private static function composePrivacySettings(array $data): array
    {
        $privacy = $data['privacy'] ?? null;
        if (!$privacy instanceof UserPrivacySetting) {
            $currentUserId = (int)($_SESSION['user_id'] ?? 0);
            $container = Container::getInstance();
            if ($currentUserId > 0 && $container !== null && $container->has(UserPrivacySettingRepositoryInterface::class)) {
                try {
                    $privacy = $container->get(UserPrivacySettingRepositoryInterface::class)->findByUserId($currentUserId);
                } catch (\Throwable) {
                    $privacy = null;
                }
            }
            if (!$privacy instanceof UserPrivacySetting) {
                $privacy = new UserPrivacySetting(['user_id' => $currentUserId]);
            }
        }
        $data['privacy'] = $privacy;
        $data['dmPrivacy'] = $privacy->dm_privacy;
        $data['birthdayVisibility'] = $privacy->birthday_visibility;
        $data['friendsVisibility'] = $privacy->friends_visibility;
        $data['showVisitors'] = $privacy->show_profile_visitors;
        return $data;
    }

    private static function composeUserProfile(array $data): array
    {
        $profileUser = $data['profileUser'] ?? $data['user'] ?? null;
        $profileUserId = is_object($profileUser) ? (int)($profileUser->id ?? 0) : 0;
        $currentUserId = (int)(function_exists('current_user_id') ? (current_user_id() ?? ($_SESSION['user_id'] ?? 0)) : ($_SESSION['user_id'] ?? 0));
        $isSelf = $currentUserId > 0 && $currentUserId === $profileUserId;
        $privacy = $data['privacy'] ?? null;
        if (!$privacy instanceof UserPrivacySetting) {
            $privacy = new UserPrivacySetting(['user_id' => $profileUserId]);
            $data['privacy'] = $privacy;
        }
        $canUploadCover = false;
        $canUploadAvatar = false;
        $container = Container::getInstance();
        if ($isSelf && $profileUserId > 0 && $container !== null && $container->has(RbacEngine::class)) {
            try {
                $rbac = $container->get(RbacEngine::class);
                $canUploadCover = $rbac->userHasCapability($profileUserId, 'profile.upload_cover');
                $canUploadAvatar = $rbac->userHasCapability($profileUserId, 'profile.upload_avatar');
            } catch (\Throwable) {
                $canUploadCover = true;
                $canUploadAvatar = true;
            }
        }
        $data['user'] = $profileUser;
        $data['profileUser'] = $profileUser;
        $data['outgoingRequest'] = $data['outgoingRequest'] ?? null;
        $data['incomingRequest'] = $data['incomingRequest'] ?? null;
        $data['currentUserId'] = $currentUserId;
        $data['userId'] = $profileUserId;
        $data['isSelf'] = $isSelf;
        $uName = is_object($profileUser) ? (string)($profileUser->username ?? __('components.forum.author')) : (string)($data['username'] ?? __('components.forum.author'));
        $uRoleId = is_object($profileUser) ? (int)($profileUser->role_id ?? 5) : 5;
        $badgeClass = 'badge--primary';
        $defaultRoleLabel = __('seed.roles.member.name');
        if ($uRoleId === 1) {
            $badgeClass = 'badge--danger';
            $defaultRoleLabel = __('seed.roles.super_admin.name');
        } elseif ($uRoleId === 2) {
            $badgeClass = 'badge--danger';
            $defaultRoleLabel = __('seed.roles.administrator.name');
        } elseif ($uRoleId === 3) {
            $badgeClass = 'badge--warning';
            $defaultRoleLabel = __('seed.roles.moderator.name');
        }
        $data['uName'] = $uName;
        $data['uEmail'] = is_object($profileUser) ? (string)($profileUser->email ?? '') : '';
        $data['uRoleId'] = $uRoleId;
        $data['badgeClass'] = $data['badgeClass'] ?? $badgeClass;
        $data['defaultRoleLabel'] = $defaultRoleLabel;
        $data['uRole'] = $data['uRole'] ?? (is_object($profileUser) ? ($profileUser->role ?? ($profileUser->role_name ?? $defaultRoleLabel)) : $defaultRoleLabel);
        $data['uRep'] = is_object($profileUser) ? (int)($profileUser->reputation ?? 0) : 0;
        $data['uJoined'] = is_object($profileUser) ? (string)($profileUser->created_at ?? '') : '';
        $data['uCustomTitle'] = is_object($profileUser) ? (string)($profileUser->custom_title ?? '') : '';
        $data['uSignature'] = is_object($profileUser) ? (string)($profileUser->signature ?? '') : '';
        $data['uPostCount'] = is_object($profileUser) ? (int)($profileUser->post_count ?? 0) : 0;
        $data['initials'] = mb_strtoupper(mb_substr($uName !== '' ? $uName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
        $data['userThreads'] = is_array($data['threads'] ?? null) ? $data['threads'] : [];
        $data['userPosts'] = is_array($data['posts'] ?? null) ? $data['posts'] : [];
        $data['userFollowers'] = is_array($data['followers'] ?? null) ? $data['followers'] : [];
        $data['userFriends'] = is_array($data['friends'] ?? null) ? $data['friends'] : [];
        $data['userVisitors'] = is_array($data['visitors'] ?? null) ? $data['visitors'] : [];
        $data['followerCount'] = (int)($data['followerCount'] ?? 0);
        $data['followingCount'] = (int)($data['followingCount'] ?? 0);
        $data['friendCount'] = (int)($data['friendCount'] ?? 0);
        $data['visitorCount'] = (int)($data['visitorCount'] ?? 0);
        $data['canViewFriends'] = (bool)($data['canViewFriends'] ?? true);
        $data['canViewBirthday'] = (bool)($data['canViewBirthday'] ?? true);
        $data['canSendDm'] = (bool)($data['canSendDm'] ?? true);
        $data['isFriend'] = (bool)($data['isFriend'] ?? false);
        $data['isFollowing'] = (bool)($data['isFollowing'] ?? false);
        $data['showVisitorsTab'] = (bool)($data['showVisitorsTab'] ?? true);
        $data['birthdayFormatted'] = (string)($data['birthdayFormatted'] ?? '');
        $data['pendingRequests'] = is_array($data['pendingRequests'] ?? null) ? $data['pendingRequests'] : [];
        $data['coverPresets'] = $data['coverPresets'] ?? ProfileGradientPresets::all();
        $data['bannerPresets'] = $data['bannerPresets'] ?? BannerSplashPreset::allPresets();
        $data['coverType'] = (string)($data['coverType'] ?? (is_object($profileUser) ? ($profileUser->cover_type ?? 'gradient') : 'gradient'));
        $data['coverGradient'] = (string)($data['coverGradient'] ?? (is_object($profileUser) ? ($profileUser->cover_gradient ?? 'sunset_blaze') : 'sunset_blaze'));
        $data['coverImage'] = (string)($data['coverImage'] ?? (is_object($profileUser) ? ($profileUser->cover_image ?? '') : ''));
        $data['coverUrl'] = (string)($data['coverUrl'] ?? (is_object($profileUser) && function_exists('cover_url') ? (cover_url($profileUser->cover_image ?? null) ?? '') : ''));
        $avatarUrl = (string)($data['avatarUrl'] ?? (is_object($profileUser) && function_exists('avatar_url') ? (avatar_url($profileUser->avatar ?? null) ?? '') : ''));
        $data['avatarUrl'] = $avatarUrl;
        $data['uAvatar'] = $avatarUrl !== '' ? $avatarUrl : (is_object($profileUser) ? (string)($profileUser->avatar ?? '') : '');
        $data['csrfToken'] = (string)($data['csrfToken'] ?? (function_exists('csrf_token') ? csrf_token() : ''));
        $data['canModerate'] = (bool)($data['canModerate'] ?? false);
        $data['canWarn'] = (bool)($data['canWarn'] ?? false);
        $data['canBan'] = (bool)($data['canBan'] ?? false);
        $data['canChangeRole'] = (bool)($data['canChangeRole'] ?? false);
        $targetActiveBan = $data['targetActiveBan'] ?? null;
        $data['hasActiveBan'] = $targetActiveBan !== null && (is_object($targetActiveBan) && method_exists($targetActiveBan, 'isActive') ? $targetActiveBan->isActive() : false);
        $data['targetWarningPoints'] = (int)($data['targetWarningPoints'] ?? 0);
        $data['canUploadCover'] = $data['canUploadCover'] ?? $canUploadCover;
        $data['canUploadAvatar'] = $data['canUploadAvatar'] ?? $canUploadAvatar;
        $externalMediaAccounts = is_array($data['externalMediaAccounts'] ?? null) ? $data['externalMediaAccounts'] : [];
        $data['externalMediaAccounts'] = $externalMediaAccounts;
        $data['externalMediaCount'] = (int)($data['externalMediaCount'] ?? count($externalMediaAccounts));
        $activeTab = (string)($data['activeTab'] ?? 'threads');
        $allowedTabs = ['threads', 'posts', 'lists', 'followers', 'friends', 'visitors', 'about'];
        $data['activeTab'] = in_array($activeTab, $allowedTabs, true) ? $activeTab : 'threads';
        return $data;
    }

    private static function composeProfileSidebar(array $data): array
    {
        $user = $data['user'] ?? null;
        $currentUserId = (int)($data['currentUserId'] ?? (function_exists('current_user_id') ? (current_user_id() ?? ($_SESSION['user_id'] ?? 0)) : ($_SESSION['user_id'] ?? 0)));
        $username = is_object($user) ? (string)($user->username ?? '') : (is_array($user) ? (string)($user['username'] ?? '') : '');
        $avatar = is_object($user) ? (string)($user->avatar ?? '') : (is_array($user) ? (string)($user['avatar'] ?? '') : '');
        $role = is_object($user) ? (string)($user->role ?? ($user->role_name ?? '')) : (is_array($user) ? (string)($user['role'] ?? ($user['role_name'] ?? '')) : '');
        $userRoleId = is_object($user) ? (int)($user->role_id ?? 0) : (is_array($user) ? (int)($user['role_id'] ?? 0) : 0);
        if ($username === '') {
            $username = (string)($data['currentUsername'] ?? ($_SESSION['username'] ?? __('components.forum.author')));
        }
        if ($avatar === '') {
            $avatar = (string)($data['currentUserAvatar'] ?? ($_SESSION['avatar'] ?? ''));
        }
        $isAdmin = $userRoleId === 1 || $currentUserId === 1
            || (function_exists('current_user_has_capability') && (current_user_has_capability('admin.access', $currentUserId) || current_user_has_capability('system.root', $currentUserId)));
        $isModerator = function_exists('current_user_has_capability') && current_user_has_capability('forum.moderate_all', $currentUserId);
        if ($userRoleId === 1 || $currentUserId === 1 || (function_exists('current_user_has_capability') && current_user_has_capability('system.root', $currentUserId))) {
            $role = (string)__('seed.roles.super_admin.name');
            $badgeClass = 'badge--danger';
        } elseif ($isAdmin) {
            $role = (string)__('seed.roles.administrator.name');
            $badgeClass = 'badge--danger';
        } elseif ($isModerator) {
            $role = (string)__('seed.roles.moderator.name');
            $badgeClass = 'badge--warning';
        } else {
            $role = (string)__('seed.roles.member.name');
            $badgeClass = 'badge--primary';
        }
        $initials = mb_strtoupper(mb_substr($username !== '' ? $username : 'M', 0, 2, 'UTF-8'), 'UTF-8');
        $activeTab = (string)($data['activeTab'] ?? ($data['activeProfileNav'] ?? 'general'));
        $data['username'] = $username;
        $data['avatar'] = $avatar;
        $data['avatarUrl'] = $avatar !== '' && function_exists('avatar_url') ? (avatar_url($avatar) ?? $avatar) : $avatar;
        $data['role'] = $role;
        $data['badgeClass'] = $badgeClass;
        $data['initials'] = $initials;
        $data['activeTab'] = $activeTab;
        $data['currentUserId'] = $currentUserId;
        $data['publicProfileUrl'] = function_exists('route') ? route('user.profile', ['username' => $username, 'id' => $currentUserId]) : '';
        $data['generalUrl'] = function_exists('route') ? route('user.settings.general') : '';
        $data['appearanceUrl'] = function_exists('route') ? route('user.settings.appearance') : '';
        $data['securityUrl'] = function_exists('route') ? route('user.settings.security') : '';
        $data['privacyUrl'] = function_exists('route') ? route('user.settings.privacy') : '';
        $data['preferencesUrl'] = function_exists('route') ? route('user.settings.preferences') : '';
        $data['friendsUrl'] = function_exists('route') ? route('user.settings.friends') : '';
        $data['subscriptionsUrl'] = function_exists('route') ? route('subscriptions.index') : '';
        $data['bookmarksUrl'] = function_exists('route') ? route('bookmarks.index') : '';
        $data['sessionsUrl'] = function_exists('route') ? route('user.sessions.index') : '';
        $data['totalBookmarks'] = $data['bookmarkCount'] ?? ($activeTab === 'bookmarks' ? ($data['total'] ?? null) : null);
        $data['totalSubscriptions'] = $data['subscriptionCount'] ?? ($activeTab === 'subscriptions' ? ($data['total'] ?? null) : null);
        $data['totalPendingFriends'] = $data['pendingFriendCount'] ?? null;
        return $data;
    }

    private static function composeAppearanceSettings(array $data): array
    {
        $user = $data['user'] ?? null;
        $userId = is_object($user) ? (int)($user->id ?? 0) : (int)($_SESSION['user_id'] ?? 0);
        $userRoleId = is_object($user) ? (int)($user->role_id ?? 0) : 0;
        $userGender = is_object($user) ? (string)($user->gender ?? 'unspecified') : 'unspecified';
        $canUploadCover = true;
        $canUploadAvatar = true;
        $container = Container::getInstance();
        if ($userRoleId === 1 || $userId === 1) {
            $canUploadCover = true;
            $canUploadAvatar = true;
        } elseif ($userId > 0 && $container !== null && $container->has(RbacEngine::class)) {
            try {
                $rbac = $container->get(RbacEngine::class);
                $canUploadCover = $rbac->userHasCapability($userId, 'profile.upload_cover');
                $canUploadAvatar = $rbac->userHasCapability($userId, 'profile.upload_avatar');
            } catch (\Throwable) {
                $canUploadCover = true;
                $canUploadAvatar = true;
            }
        }
        $data['canUploadCover'] = $data['canUploadCover'] ?? $canUploadCover;
        $data['canUploadAvatar'] = $data['canUploadAvatar'] ?? $canUploadAvatar;
        $data['coverPresets'] = $data['coverPresets'] ?? ProfileGradientPresets::all();
        $data['bannerPresets'] = $data['bannerPresets'] ?? BannerSplashPreset::allPresets();
        $data['avatarPresets'] = $data['avatarPresets'] ?? AvatarPreset::byGender($userGender);
        return $data;
    }
}
