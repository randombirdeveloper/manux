<?php

declare(strict_types=1);

namespace App\Services;

use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\I18n\Translator;
use App\Domain\Repositories\ProfileVisitorRepositoryInterface;
use App\Domain\Repositories\UserFollowRepositoryInterface;
use App\Domain\Repositories\UserFriendshipRepositoryInterface;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface;
use DateTime;
use Throwable;

final class UserProfileDataAssembler
{
    public function __construct(
        private readonly ?ThreadRepositoryInterface $threads,
        private readonly ?PostRepositoryInterface $posts,
        private readonly ?UserFollowRepositoryInterface $follows,
        private readonly ?UserFriendshipRepositoryInterface $friendships,
        private readonly ?ProfileVisitorRepositoryInterface $visitors,
        private readonly ?SettingsRepositoryInterface $settings,
        private readonly Translator $translator
    ) {
    }

    public function resolveUserThreads(int $profileUserId): array
    {
        $threads = $this->threads !== null ? $this->threads->findByUser($profileUserId, 20) : [];
        if (!empty($threads) && $this->posts !== null) {
            $threadIds = array_values(array_filter(array_map(
                static fn (mixed $t): int => (int)(is_object($t) ? ($t->id ?? 0) : ($t['id'] ?? 0)),
                $threads
            )));
            $replyCounts = !empty($threadIds) ? $this->posts->getReplyCountsForThreads($threadIds) : [];
            foreach ($threads as &$th) {
                $tid = (int)(is_object($th) ? ($th->id ?? 0) : ($th['id'] ?? 0));
                if (isset($replyCounts[$tid])) {
                    if (is_object($th)) {
                        $th->reply_count = max((int)($th->reply_count ?? 0), (int)$replyCounts[$tid]);
                    } elseif (is_array($th)) {
                        $th['reply_count'] = max((int)($th['reply_count'] ?? 0), (int)$replyCounts[$tid]);
                    }
                }
            }
            unset($th);
        }
        return $threads;
    }

    public function resolveUserPosts(int $profileUserId, int $currentUserId): array
    {
        $rawPosts = $this->posts !== null ? $this->posts->findByUser($profileUserId, 50) : [];
        $posts = [];
        if (!empty($rawPosts) && $this->threads !== null) {
            $threadIds = [];
            foreach ($rawPosts as $p) {
                $thId = (int)(is_object($p) ? ($p->thread_id ?? 0) : ($p['thread_id'] ?? 0));
                if ($thId > 0) {
                    $threadIds[] = $thId;
                }
            }
            $threadIds = array_values(array_unique($threadIds));
            $threadsById = [];
            if (!empty($threadIds)) {
                $foundThreads = $this->threads->findBy(['id' => $threadIds]);
                foreach ($foundThreads as $th) {
                    if ($th instanceof Thread && empty($th->deleted_at)) {
                        $threadsById[(int)$th->id] = $th;
                    }
                }
            }
            foreach ($rawPosts as $p) {
                $thId = (int)(is_object($p) ? ($p->thread_id ?? 0) : ($p['thread_id'] ?? 0));
                if (isset($threadsById[$thId])) {
                    $thObj = $threadsById[$thId];
                    $thTitle = function_exists('localized_value') ? localized_value((string)$thObj->title) : (string)$thObj->title;
                    if (is_object($p)) {
                        $p->thread_title = $thTitle;
                        $p->thread_slug = (string)$thObj->slug;
                    } elseif (is_array($p)) {
                        $p['thread_title'] = $thTitle;
                        $p['thread_slug'] = (string)$thObj->slug;
                    }
                    $posts[] = $p;
                    if (count($posts) >= 20) {
                        break;
                    }
                }
            }
        }

        if (!empty($posts) && class_exists(\App\Core\Container::class) && \App\Core\Container::getInstance()->has(\App\Application\Contracts\ContentAccessConstraintInterface::class)) {
            $contentAccess = \App\Core\Container::getInstance()->get(\App\Application\Contracts\ContentAccessConstraintInterface::class);
            foreach ($posts as &$p) {
                $thId = (int)(is_object($p) ? ($p->thread_id ?? 0) : ($p['thread_id'] ?? 0));
                if ($thId > 0 && !$contentAccess->canAccessThread($currentUserId, $thId)) {
                    $txt = function_exists('__') ? (string)__('adult_content.content_hidden') : 'Adult content (+18)';
                    if (is_object($p)) {
                        $p->content = $txt;
                    } else {
                        $p['content'] = $txt;
                    }
                }
            }
            unset($p);
        }

        return $posts;
    }

    public function resolveAggregates(int $profileUserId): array
    {
        $cacheKey = "user_profile_aggregates_{$profileUserId}";
        $cache = function_exists('app') && app()->has(\App\Cache\HybridCacheManager::class)
            ? app(\App\Cache\HybridCacheManager::class)
            : (function_exists('app') && app()->has(\Psr\SimpleCache\CacheInterface::class) ? app(\Psr\SimpleCache\CacheInterface::class) : null);

        $cached = ($cache !== null) ? $cache->get($cacheKey) : null;
        if (is_array($cached)) {
            return [
                'followerCount' => (int)($cached['followerCount'] ?? 0),
                'followingCount' => (int)($cached['followingCount'] ?? 0),
                'friendCount' => (int)($cached['friendCount'] ?? 0),
                'visitorCount' => (int)($cached['visitorCount'] ?? 0),
            ];
        }

        $res = [
            'followerCount' => $this->follows !== null ? $this->follows->getFollowerCount($profileUserId) : 0,
            'followingCount' => $this->follows !== null ? $this->follows->getFollowingCount($profileUserId) : 0,
            'friendCount' => $this->friendships !== null ? $this->friendships->getFriendCount($profileUserId) : 0,
            'visitorCount' => $this->visitors !== null ? $this->visitors->getVisitorCount($profileUserId) : 0,
        ];

        if ($cache !== null) {
            $cache->set($cacheKey, $res, 60);
        }

        return $res;
    }

    public function formatBirthday(User $user, bool $canViewBirthday): string
    {
        if ($user->birthday === null || $user->birthday === '' || !$canViewBirthday) {
            return '';
        }

        $format = (string)($this->settings?->findByKey('birthday_format')?->value_text ?? 'd.m.Y');
        $showAge = ($this->settings?->findByKey('birthday_show_age')?->value_text ?? '1') !== '0';

        try {
            $bDate = new DateTime((string)$user->birthday);
            $age = (new DateTime())->diff($bDate)->y;
            $res = $bDate->format($format);
            return $showAge ? ($res . ' (' . $age . ' ' . $this->translator->trans('theme.profile.years_old') . ')') : $res;
        } catch (Throwable) {
            return (string)$user->birthday;
        }
    }

    public function resolveModerationData(int $currentUserId, int $profileUserId, bool $isSelf): array
    {
        $res = [
            'canModerate' => false, 'canWarn' => false, 'canBan' => false,
            'canChangeRole' => false, 'targetActiveBan' => null, 'targetWarningPoints' => 0,
        ];

        if ($currentUserId <= 0 || $isSelf) {
            return $res;
        }

        try {
            $modPerms = function_exists('app') && app()->has(\App\Application\Moderation\ModerationPermissionService::class)
                ? app(\App\Application\Moderation\ModerationPermissionService::class) : null;
            if ($modPerms !== null && $modPerms->canAccessPanel($currentUserId)) {
                $res['canModerate'] = true;
                $res['canWarn'] = $modPerms->canWarnUser($currentUserId, $profileUserId);
                $res['canBan'] = $modPerms->canBanUser($currentUserId, $profileUserId, 'site');
                $res['canChangeRole'] = $modPerms->isSuperAdmin($currentUserId)
                    || (function_exists('app') && app()->has(\App\Application\Contracts\PrincipalAuthorizationInterface::class)
                        && app(\App\Application\Contracts\PrincipalAuthorizationInterface::class)->allows($currentUserId, \App\Domain\Enums\SystemCapability::MEMBER_EDIT_ROLE));

                $banService = function_exists('app') && app()->has(\App\Application\Moderation\BanEnforcementService::class)
                    ? app(\App\Application\Moderation\BanEnforcementService::class) : null;
                $res['targetActiveBan'] = $banService !== null ? $banService->getActiveSiteBan($profileUserId) : null;

                $warningEngine = function_exists('app') && app()->has(\App\Plugins\WarningSystemPlugin\Services\WarningEngine::class)
                    ? app(\App\Plugins\WarningSystemPlugin\Services\WarningEngine::class) : null;
                $res['targetWarningPoints'] = $warningEngine !== null ? $warningEngine->getUserActiveWarningPoints($profileUserId) : 0;
            }
        } catch (Throwable) {
            $res['canModerate'] = false;
        }

        return $res;
    }

    public function checkCoverPermission(User $user): bool
    {
        if ($user->role_id === null || !function_exists('app') || !app()->has(\App\Auth\RbacEngine::class)) {
            return false;
        }
        try {
            return (bool)app(\App\Auth\RbacEngine::class)->roleHasPermission((int)$user->role_id, \App\Domain\Enums\SystemCapability::PROFILE_UPLOAD_COVER);
        } catch (Throwable) {
            return false;
        }
    }

    public function resolveExternalMediaAccounts(int $profileUserId): array
    {
        if ($profileUserId <= 0) {
            return [];
        }
        try {
            $service = function_exists('app') && app()->has(ExternalMediaListAccountService::class)
                ? app(ExternalMediaListAccountService::class)
                : new ExternalMediaListAccountService(settings: $this->settings);
            return $service->getUserExternalAccounts($profileUserId);
        } catch (Throwable) {
            return [];
        }
    }
}
