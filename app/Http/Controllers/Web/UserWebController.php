<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Domain\Entities\UserPrivacySetting;
use App\Domain\Repositories\PostRepositoryInterface;
use App\Domain\Repositories\ProfileVisitorRepositoryInterface;
use App\Domain\Repositories\SettingsRepositoryInterface;
use App\Domain\Repositories\ThreadRepositoryInterface;
use App\Domain\Repositories\UserFollowRepositoryInterface;
use App\Domain\Repositories\UserFriendshipRepositoryInterface;
use App\Domain\Repositories\UserPrivacySettingRepositoryInterface;
use App\Domain\Repositories\UserRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;
use DateTime;

class UserWebController
{
    private ?UserRepositoryInterface $users;
    private ?ThreadRepositoryInterface $threads;
    private ?PostRepositoryInterface $posts;
    private ?UserFollowRepositoryInterface $follows;
    private ?UserFriendshipRepositoryInterface $friendships;
    private ?ProfileVisitorRepositoryInterface $visitors;
    private ?UserPrivacySettingRepositoryInterface $privacySettings;
    private ?SettingsRepositoryInterface $settings;
    private Translator $translator;
    private TemplateEngine $view;

    public function __construct(
        ?UserRepositoryInterface $users = null,
        ?ThreadRepositoryInterface $threads = null,
        ?PostRepositoryInterface $posts = null,
        ?UserFollowRepositoryInterface $follows = null,
        ?UserFriendshipRepositoryInterface $friendships = null,
        ?ProfileVisitorRepositoryInterface $visitors = null,
        ?UserPrivacySettingRepositoryInterface $privacySettings = null,
        ?SettingsRepositoryInterface $settings = null,
        ?Translator $translator = null,
        ?TemplateEngine $view = null
    ) {
        $this->users = $users ?? (function_exists('app') && app()->has(UserRepositoryInterface::class) ? app(UserRepositoryInterface::class) : null);
        $this->threads = $threads ?? (function_exists('app') && app()->has(ThreadRepositoryInterface::class) ? app(ThreadRepositoryInterface::class) : null);
        $this->posts = $posts ?? (function_exists('app') && app()->has(PostRepositoryInterface::class) ? app(PostRepositoryInterface::class) : null);
        $this->follows = $follows ?? (function_exists('app') && app()->has(UserFollowRepositoryInterface::class) ? app(UserFollowRepositoryInterface::class) : null);
        $this->friendships = $friendships ?? (function_exists('app') && app()->has(UserFriendshipRepositoryInterface::class) ? app(UserFriendshipRepositoryInterface::class) : null);
        $this->visitors = $visitors ?? (function_exists('app') && app()->has(ProfileVisitorRepositoryInterface::class) ? app(ProfileVisitorRepositoryInterface::class) : null);
        $this->privacySettings = $privacySettings ?? (function_exists('app') && app()->has(UserPrivacySettingRepositoryInterface::class) ? app(UserPrivacySettingRepositoryInterface::class) : null);
        $this->settings = $settings ?? (function_exists('app') && app()->has(SettingsRepositoryInterface::class) ? app(SettingsRepositoryInterface::class) : null);
        $this->translator = $translator ?? app(Translator::class);
        $this->view = $view ?? app(TemplateEngine::class);
    }

    public function profile(Psr7Request $request, string $username = '', ?int $id = null, string $slug = ''): Psr7Response
    {
        $rawTarget = $slug !== '' ? $slug : $username;
        if ($id === null || $id <= 0) {
            [$parsedUsername, $parsedId] = \App\Services\UserSlugService::parse($rawTarget);
            if ($parsedId !== null && $parsedId > 0 && $parsedUsername !== null && $parsedUsername !== '') {
                $id = $parsedId;
                $username = $parsedUsername;
            }
        }

        if ($id === null || $id <= 0 || $username === '' || ctype_digit($username)) {
            $notFoundMsg = $this->translator->trans('messages.not_found_404');
            $html = $this->view->render('errors/404', ['message' => $notFoundMsg], 'layouts/main');
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $user = $this->users !== null ? $this->users->find((int)$id) : null;

        if (!$user instanceof User) {
            $notFoundMsg = $this->translator->trans('messages.not_found_404');
            $html = $this->view->render('errors/404', ['message' => $notFoundMsg], 'layouts/main');
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        $expectedSlug = \App\Services\UserSlugService::slugify($user->username);
        $providedSlug = \App\Services\UserSlugService::slugify($username);
        if ($expectedSlug !== $providedSlug) {
            $canonicalUrl = function_exists('route')
                ? route('user.profile', ['username' => $user->username, 'id' => (string)$user->id])
                : ('/u/' . \App\Services\UserSlugService::generate($user->username, (int)$user->id));
            return new Psr7Response(301, ['Location' => $canonicalUrl]);
        }

        $currentUserId = function_exists('current_user_id') ? (int)(current_user_id() ?? 0) : 0;
        $profileUserId = (int)$user->id;
        $isSelf = $currentUserId > 0 && $currentUserId === $profileUserId;

        $privacy = $this->privacySettings !== null ? $this->privacySettings->getByUserId($profileUserId) : new UserPrivacySetting();

        $isFriend = false;
        if ($currentUserId > 0) {
            $isFriend = (bool)\App\Events\Hook::applyFilters('user.relationship.are_friends', false, [
                'user_id' => $currentUserId,
                'target_user_id' => $profileUserId,
                'friendships' => $this->friendships,
            ]);
        }

        $hasBypassPermission = false;
        if ($currentUserId > 0 && function_exists('app') && app()->has(\App\Application\Contracts\PrincipalAuthorizationInterface::class)) {
            $auth = app(\App\Application\Contracts\PrincipalAuthorizationInterface::class);
            $hasBypassPermission = $auth->allows($currentUserId, 'profiles.view_private') || $auth->roleId($currentUserId) === 1 || $currentUserId === 1;
        }

        $canAccessProfile = $privacy->canViewProfile($isFriend, $isSelf, $hasBypassPermission);

        if (!$canAccessProfile) {
            $html = $this->view->render('user/private_profile', [
                'user' => $user,
                'title' => $user->username,
            ], 'layouts/main');
            return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
        }

        if ($hasBypassPermission && !$isSelf) {
            if (function_exists('app') && app()->has(\App\Security\AuditLoggerInterface::class)) {
                app(\App\Security\AuditLoggerInterface::class)->log('profiles.view_private', $currentUserId, [
                    'target_user_id' => $profileUserId,
                ]);
            }
        }

        if ($currentUserId > 0 && !$isSelf && $this->visitors !== null) {
            $this->visitors->recordVisit($profileUserId, $currentUserId);
        }

        $threads = $this->threads !== null ? $this->threads->findByUser($profileUserId, 20) : [];
        $rawPosts = $this->posts !== null ? $this->posts->findByUser($profileUserId, 50) : [];
        $posts = [];
        if (!empty($rawPosts) && $this->threads !== null) {
            foreach ($rawPosts as $p) {
                $pObj = is_object($p);
                $thId = (int)($pObj ? ($p->thread_id ?? 0) : ($p['thread_id'] ?? 0));
                if ($thId > 0) {
                    $th = $this->threads->find($thId);
                    if ($th instanceof Thread && empty($th->deleted_at)) {
                        $posts[] = $p;
                        if (count($posts) >= 20) {
                            break;
                        }
                    }
                }
            }
        }

        if (!empty($posts) && class_exists(\App\Core\Container::class) && \App\Core\Container::getInstance()->has(\App\Application\Contracts\ContentAccessConstraintInterface::class)) {
            $contentAccess = \App\Core\Container::getInstance()->get(\App\Application\Contracts\ContentAccessConstraintInterface::class);
            foreach ($posts as &$p) {
                $pObj = is_object($p);
                $thId = (int)($pObj ? ($p->thread_id ?? 0) : ($p['thread_id'] ?? 0));
                if ($thId > 0 && !$contentAccess->canAccessThread($currentUserId, $thId)) {
                    if ($pObj) {
                        $p->content = function_exists('__') ? (string)__('adult_content.content_hidden') : 'Adult content (+18)';
                    } else {
                        $p['content'] = function_exists('__') ? (string)__('adult_content.content_hidden') : 'Adult content (+18)';
                    }
                }
            }
            unset($p);
        }

        $cacheKey = "user_profile_aggregates_{$profileUserId}";
        $cache = function_exists('app') && app()->has(\App\Cache\HybridCacheManager::class)
            ? app(\App\Cache\HybridCacheManager::class)
            : (function_exists('app') && app()->has(\Psr\SimpleCache\CacheInterface::class) ? app(\Psr\SimpleCache\CacheInterface::class) : null);

        $cachedAggregates = ($cache !== null) ? $cache->get($cacheKey) : null;
        if (is_array($cachedAggregates)) {
            $followerCount = (int)($cachedAggregates['followerCount'] ?? 0);
            $followingCount = (int)($cachedAggregates['followingCount'] ?? 0);
            $friendCount = (int)($cachedAggregates['friendCount'] ?? 0);
            $visitorCount = (int)($cachedAggregates['visitorCount'] ?? 0);
        } else {
            $followerCount = $this->follows !== null ? $this->follows->getFollowerCount($profileUserId) : 0;
            $followingCount = $this->follows !== null ? $this->follows->getFollowingCount($profileUserId) : 0;
            $friendCount = $this->friendships !== null ? $this->friendships->getFriendCount($profileUserId) : 0;
            $visitorCount = $this->visitors !== null ? $this->visitors->getVisitorCount($profileUserId) : 0;
            if ($cache !== null) {
                $cache->set($cacheKey, [
                    'followerCount' => $followerCount,
                    'followingCount' => $followingCount,
                    'friendCount' => $friendCount,
                    'visitorCount' => $visitorCount,
                ], 60);
            }
        }
        $followers = $this->follows !== null ? $this->follows->getFollowers($profileUserId, 50) : [];

        $isFollowing = ($currentUserId > 0 && $this->follows !== null) && $this->follows->isFollowing($currentUserId, $profileUserId);

        $outgoingRequest = ($currentUserId > 0 && $this->friendships !== null) ? $this->friendships->findRequest($currentUserId, $profileUserId) : null;
        $incomingRequest = ($currentUserId > 0 && $this->friendships !== null) ? $this->friendships->findRequest($profileUserId, $currentUserId) : null;

        $canViewFriends = $privacy->canViewFriends($isFriend, $isSelf);
        $canViewBirthday = $privacy->canViewBirthday($isFriend, $isSelf);
        $canSendDm = $privacy->canSendDm($isFriend, $isSelf);

        $friends = ($canViewFriends && $this->friendships !== null) ? $this->friendships->getFriends($profileUserId, 50) : [];

        $limitSetting = (int)($this->settings?->findByKey('profile_visitor_limit')?->value_text ?? 20);
        if ($limitSetting <= 0) {
            $limitSetting = 20;
        }

        $showVisitorsTab = $isSelf || (bool)$privacy->show_profile_visitors;
        $visitors = ($showVisitorsTab && $this->visitors !== null) ? $this->visitors->getRecentVisitors($profileUserId, $limitSetting) : [];
        $visitorCount = $this->visitors !== null ? $this->visitors->getVisitorCount($profileUserId) : 0;

        $birthdayFormatted = '';
        if ($user->birthday !== null && $user->birthday !== '' && $canViewBirthday) {
            $birthdayFormat = (string)($this->settings?->findByKey('birthday_format')?->value_text ?? 'd.m.Y');
            $birthdayShowAge = ($this->settings?->findByKey('birthday_show_age')?->value_text ?? '1') !== '0';

            try {
                $bDate = new DateTime($user->birthday);
                $today = new DateTime();
                $age = $today->diff($bDate)->y;
                $birthdayFormatted = $bDate->format($birthdayFormat);
                if ($birthdayShowAge) {
                    $birthdayFormatted .= ' (' . $age . ' ' . $this->translator->trans('theme.profile.years_old') . ')';
                }
            } catch (\Throwable) {
                $birthdayFormatted = (string)$user->birthday;
            }
        }

        $pendingRequests = $isSelf ? $this->friendships->getPendingRequests($profileUserId) : [];

        $activeTab = \App\Services\ProfileTabService::normalizeTab((string)($request->getQueryParams()['tab'] ?? 'threads'));

        $viewData = [
            'user' => $user,
            'threads' => $threads,
            'posts' => $posts,
            'followers' => $followers,
            'followerCount' => $followerCount,
            'followingCount' => $followingCount,
            'friends' => $friends,
            'friendCount' => $friendCount,
            'canViewFriends' => $canViewFriends,
            'canViewBirthday' => $canViewBirthday,
            'canSendDm' => $canSendDm,
            'birthdayFormatted' => $birthdayFormatted,
            'privacy' => $privacy,
            'isFriend' => $isFriend,
            'isFollowing' => $isFollowing,
            'outgoingRequest' => $outgoingRequest,
            'incomingRequest' => $incomingRequest,
            'visitors' => $visitors,
            'visitorCount' => $visitorCount,
            'showVisitorsTab' => $showVisitorsTab,
            'pendingRequests' => $pendingRequests,
            'coverPresets' => \App\Services\ProfileGradientPresets::all(),
            'bannerPresets' => \App\Domain\Enums\BannerSplashPreset::allPresets(),
            'canUploadCover' => ($user->role_id !== null && function_exists('app') && app()->has(\App\Auth\RbacEngine::class) && (function () use ($user): bool {
                try {
                    return (bool)app(\App\Auth\RbacEngine::class)->roleHasPermission((int)$user->role_id, 'profile.upload_cover');
                } catch (\Throwable) {
                    return false;
                }
            })()),
            'coverGradient' => $user->cover_gradient !== '' ? $user->cover_gradient : 'sunset_blaze',
            'coverImage' => (string)($user->cover_image ?? ''),
            'coverUrl' => \App\Core\UploadPathConfig::getCoverUrl($user->cover_image),
            'avatarUrl' => \App\Core\UploadPathConfig::getAvatarUrl($user->avatar),
            'title' => $user->username,
            'activeTab' => $activeTab,
        ];

        if (\App\Services\ProfileTabService::isPartialRequest($request)) {
            $html = \App\Services\ProfileTabService::renderTabPane($this->view, $activeTab, $viewData);
            return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8', 'X-View-Kind' => 'fragment'], $html);
        }

        $html = $this->view->render('user/profile', $viewData, 'layouts/main');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8', 'X-View-Kind' => 'page'], $html);
    }
}
