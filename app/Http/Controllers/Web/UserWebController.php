<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Domain\Entities\User;
use App\Domain\Entities\UserPrivacySetting;
use App\Domain\Enums\HttpHeader;
use App\Domain\Enums\ViewKind;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Domain\Repositories\ProfileVisitorRepositoryInterface;
use App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Domain\Repositories\UserFollowRepositoryInterface;
use App\Domain\Repositories\UserFriendshipRepositoryInterface;
use App\Domain\Repositories\UserPrivacySettingRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Services\UserProfileDataAssembler;
use App\Services\UserSlugService;
use App\View\TemplateEngine;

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
    private UserProfileDataAssembler $dataAssembler;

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
        ?TemplateEngine $view = null,
        ?UserProfileDataAssembler $dataAssembler = null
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
        if ($dataAssembler !== null) {
            $this->dataAssembler = $dataAssembler;
        } else {
            $this->dataAssembler = new UserProfileDataAssembler(
                $this->threads,
                $this->posts,
                $this->follows,
                $this->friendships,
                $this->visitors,
                $this->settings,
                $this->translator
            );
        }
    }

    public function profile(Psr7Request $request, string $username = '', ?int $id = null, string $slug = ''): Psr7Response
    {
        $rawTarget = $slug !== '' ? $slug : $username;
        if ($id === null || $id <= 0) {
            [$parsedUsername, $parsedId] = UserSlugService::parse($rawTarget);
            if ($parsedId !== null && $parsedId > 0 && $parsedUsername !== null && $parsedUsername !== '') {
                $id = $parsedId;
                $username = $parsedUsername;
            }
        }

        if ($id === null || $id <= 0 || $username === '' || ctype_digit($username)) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $this->view->render('errors/content-missing', [
                'title' => $this->translator->trans('messages.not_found_404'),
                'message' => $this->translator->trans('messages.not_found_404'),
                'contentType' => 'user',
                'pageTitle' => $this->translator->trans('messages.not_found_404'),
            ], 'layouts/main'));
        }

        $user = $this->users !== null ? $this->users->find((int)$id) : null;
        if (!$user instanceof User) {
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=UTF-8'], $this->view->render('errors/content-missing', [
                'title' => $this->translator->trans('messages.not_found_404'),
                'message' => $this->translator->trans('messages.not_found_404'),
                'contentType' => 'user',
                'pageTitle' => $this->translator->trans('messages.not_found_404'),
            ], 'layouts/main'));
        }

        $expectedSlug = UserSlugService::slugify($user->username);
        $providedSlug = UserSlugService::slugify($username);
        if ($expectedSlug !== $providedSlug) {
            $canonicalUrl = function_exists('route')
                ? route('user.profile', ['username' => $user->username, 'id' => (string)$user->id])
                : ('/u/' . UserSlugService::generate($user->username, (int)$user->id));
            return new Psr7Response(301, ['Location' => $canonicalUrl]);
        }

        $currentUserId = function_exists('current_user_id') ? (int)(current_user_id() ?? 0) : 0;
        $profileUserId = (int)$user->id;
        $isSelf = $currentUserId > 0 && $currentUserId === $profileUserId;

        $privacy = $this->privacySettings !== null ? $this->privacySettings->getByUserId($profileUserId) : new UserPrivacySetting();
        $isFriend = $currentUserId > 0 && (bool)\App\Events\Hook::applyFilters('user.relationship.are_friends', false, [
            'user_id' => $currentUserId, 'target_user_id' => $profileUserId, 'friendships' => $this->friendships,
        ]);

        $hasBypassPermission = false;
        if ($currentUserId > 0 && function_exists('app') && app()->has(\App\Application\Contracts\PrincipalAuthorizationInterface::class)) {
            $auth = app(\App\Application\Contracts\PrincipalAuthorizationInterface::class);
            $hasBypassPermission = $auth->allows($currentUserId, \App\Domain\Enums\SystemCapability::PROFILES_VIEW_PRIVATE) || $auth->roleId($currentUserId) === 1 || $currentUserId === 1;
        }

        if (!$privacy->canViewProfile($isFriend, $isSelf, $hasBypassPermission)) {
            return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $this->view->render('user/private_profile', ['user' => $user, 'title' => $user->username], 'layouts/main'));
        }

        if ($hasBypassPermission && !$isSelf && function_exists('app') && app()->has(\App\Security\AuditLoggerInterface::class)) {
            app(\App\Security\AuditLoggerInterface::class)->log('profiles.view_private', $currentUserId, ['target_user_id' => $profileUserId]);
        }
        if ($currentUserId > 0 && !$isSelf && $this->visitors !== null) {
            $this->visitors->recordVisit($profileUserId, $currentUserId);
        }

        $threads = $this->dataAssembler->resolveUserThreads($profileUserId);
        $posts = $this->dataAssembler->resolveUserPosts($profileUserId, $currentUserId);
        $counts = $this->dataAssembler->resolveAggregates($profileUserId);

        $limitSetting = max(1, (int)($this->settings?->findByKey('profile_visitor_limit')?->value_text ?? 20));
        $showVisitorsTab = $isSelf || (bool)$privacy->show_profile_visitors;
        $visitors = ($showVisitorsTab && $this->visitors !== null) ? $this->visitors->getRecentVisitors($profileUserId, $limitSetting) : [];
        $birthdayFormatted = $this->dataAssembler->formatBirthday($user, $privacy->canViewBirthday($isFriend, $isSelf));

        $modData = $this->dataAssembler->resolveModerationData($currentUserId, $profileUserId, $isSelf);
        $externalMediaAccounts = $this->dataAssembler->resolveExternalMediaAccounts($profileUserId);
        $userMediaLists = [];
        if (function_exists('app') && app()->has(\App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaListDiscoveryRepositoryInterface::class)) {
            $viewerRoleId = ($currentUserId > 0 && isset($auth)) ? $auth->roleId($currentUserId) : null;
            $paginatedLists = app(\App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaListDiscoveryRepositoryInterface::class)->getUserLists(
                $profileUserId,
                new \App\Plugins\MediaLibraryPlugin\Application\DTOs\MediaListDiscoveryFilters(),
                $currentUserId,
                $viewerRoleId
            );
            $userMediaLists = $paginatedLists->getItems();
        }
        $activeTab = \App\Services\ProfileTabService::normalizeTab((string)($request->getQueryParams()['tab'] ?? 'threads'));

        $viewData = array_merge([
            'user' => $user, 'threads' => $threads, 'posts' => $posts,
            'externalMediaAccounts' => $externalMediaAccounts,
            'userMediaLists' => $userMediaLists,
            'externalMediaCount' => count($externalMediaAccounts) + count($userMediaLists),
            'followers' => $this->follows !== null ? $this->follows->getFollowers($profileUserId, 50) : [],
            'followerCount' => $counts['followerCount'], 'followingCount' => $counts['followingCount'],
            'friends' => ($privacy->canViewFriends($isFriend, $isSelf) && $this->friendships !== null) ? $this->friendships->getFriends($profileUserId, 50) : [],
            'friendCount' => $counts['friendCount'], 'canViewFriends' => $privacy->canViewFriends($isFriend, $isSelf),
            'canViewBirthday' => $privacy->canViewBirthday($isFriend, $isSelf), 'canSendDm' => $privacy->canSendDm($isFriend, $isSelf),
            'birthdayFormatted' => $birthdayFormatted, 'privacy' => $privacy, 'isFriend' => $isFriend,
            'isFollowing' => ($currentUserId > 0 && $this->follows !== null) && $this->follows->isFollowing($currentUserId, $profileUserId),
            'outgoingRequest' => ($currentUserId > 0 && $this->friendships !== null) ? $this->friendships->findRequest($currentUserId, $profileUserId) : null,
            'incomingRequest' => ($currentUserId > 0 && $this->friendships !== null) ? $this->friendships->findRequest($profileUserId, $currentUserId) : null,
            'visitors' => $visitors, 'visitorCount' => $counts['visitorCount'], 'showVisitorsTab' => $showVisitorsTab,
            'pendingRequests' => $isSelf && $this->friendships !== null ? $this->friendships->getPendingRequests($profileUserId) : [],
            'coverPresets' => \App\Services\ProfileGradientPresets::all(), 'bannerPresets' => \App\Domain\Enums\BannerSplashPreset::allPresets(),
            'canUploadCover' => $this->dataAssembler->checkCoverPermission($user),
            'coverGradient' => $user->cover_gradient !== '' ? $user->cover_gradient : 'sunset_blaze',
            'coverImage' => (string)($user->cover_image ?? ''),
            'coverUrl' => \App\Core\UploadPathConfig::getCoverUrl($user->cover_image),
            'avatarUrl' => \App\Core\UploadPathConfig::getAvatarUrl($user->avatar),
            'title' => $user->username, 'activeTab' => $activeTab,
        ], $modData);

        if (\App\Services\ProfileTabService::isPartialRequest($request)) {
            return new Psr7Response(200, [HttpHeader::ContentType->value => 'text/html; charset=UTF-8', HttpHeader::ViewKind->value => ViewKind::Fragment->value], \App\Services\ProfileTabService::renderTabPane($this->view, $activeTab, $viewData));
        }

        return new Psr7Response(200, [HttpHeader::ContentType->value => 'text/html; charset=UTF-8', HttpHeader::ViewKind->value => ViewKind::Page->value], $this->view->render('user/profile', $viewData, 'layouts/main'));
    }
}
