<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Core\Container;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Modules\Discovery\Application\Service\DiscoveryFeedQueryService;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;

final class WidgetViewComposer
{
    public static function compose(string $key, array $data): array
    {
        return match ($key) {
            'partials/sidebar' => self::composeSidebar($data),
            'partials/widgets/latest-members-strip' => self::composeLatestMembersStrip($data),
            'partials/widgets/sidebar-new-members' => self::composeSidebarNewMembers($data),
            'partials/widgets/sidebar-profile-posts' => self::composeSidebarProfilePosts($data),
            'partials/widgets/sidebar-recent-posts' => self::composeSidebarRecentPosts($data),
            'partials/widgets/sidebar-trending' => self::composeSidebarTrending($data),
            'partials/feed-widget' => self::composeFeedWidget($data),
            default => $data,
        };
    }

    private static function composeSidebar(array $data): array
    {
        $container = Container::getInstance();
        $uRepo = ($container !== null && $container->has(UserRepositoryInterface::class))
            ? $container->get(UserRepositoryInterface::class)
            : null;

        $currentUserId = (int)($data['currentUserId'] ?? ($_SESSION['user_id'] ?? ($_SESSION['user']['id'] ?? ($_SESSION['auth_user_id'] ?? (function_exists('current_user_id') ? (current_user_id() ?? 0) : 0)))));
        $data['currentUserId'] = $currentUserId;

        if ($currentUserId > 0) {
            $userObj = null;
            if ($uRepo !== null) {
                try {
                    $userObj = method_exists($uRepo, 'findById') ? $uRepo->findById($currentUserId) : $uRepo->find($currentUserId);
                } catch (\Throwable) {
                    $userObj = null;
                }
            }
            $username = (string)($data['currentUsername'] ?? ($userObj->username ?? ($_SESSION['username'] ?? ($_SESSION['user']['username'] ?? ''))));
            $rawAvatar = (string)($userObj->avatar ?? ($_SESSION['avatar'] ?? ($_SESSION['user']['avatar'] ?? '')));
            $avatarUrl = (string)($data['currentUserAvatar'] ?? (function_exists('avatar_url') ? avatar_url($rawAvatar) : \App\Core\UploadPathConfig::getAvatarUrl($rawAvatar)));
            $roleId = (int)($userObj->role_id ?? ($_SESSION['role_id'] ?? ($_SESSION['user']['role_id'] ?? 4)));
            $roleLabel = match ($roleId) {
                1 => (string)__('seed.roles.super_admin.name'),
                2 => (string)__('seed.roles.administrator.name'),
                3 => (string)__('seed.roles.moderator.name'),
                default => (string)__('seed.roles.member.name'),
            };
            $userThreads = 0;
            $userPosts = 0;
            if ($container !== null) {
                try {
                    if ($container->has(ThreadRepositoryInterface::class)) {
                        $userThreads = (int)$container->get(ThreadRepositoryInterface::class)->count(['user_id' => $currentUserId]);
                    }
                    if ($container->has(PostRepositoryInterface::class)) {
                        $userPosts = (int)$container->get(PostRepositoryInterface::class)->count(['user_id' => $currentUserId]);
                    }
                } catch (\Throwable) {
                    $userThreads = 0;
                    $userPosts = 0;
                }
            }
            $data['currentUsername'] = $username;
            $data['currentUserAvatar'] = $avatarUrl;
            $data['userInitials'] = mb_strtoupper(mb_substr($username !== '' ? $username : 'U', 0, 2, 'UTF-8'), 'UTF-8');
            $data['currentUserRole'] = (string)($data['currentUserRole'] ?? $roleLabel);
            $data['currentUserPoints'] = (int)($data['currentUserPoints'] ?? ($userObj->reputation ?? ($userObj->points ?? ($_SESSION['user']['reputation'] ?? 0))));
            $data['statThreads'] = (int)($data['statThreads'] ?? $userThreads);
            $data['statPosts'] = (int)($data['statPosts'] ?? $userPosts);
        }

        $onlineMembersList = $data['onlineUsers'] ?? [];
        if (empty($onlineMembersList) && $uRepo !== null) {
            try {
                $onlineMembersList = method_exists($uRepo, 'findLatest')
                    ? $uRepo->findLatest(8)
                    : $uRepo->findBy(['is_active' => 1], ['created_at' => 'DESC'], 8);
            } catch (\Throwable) {
                $onlineMembersList = [];
            }
        }
        $data['onlineMembersList'] = $onlineMembersList;
        return $data;
    }

    private static function composeLatestMembersStrip(array $data): array
    {
        $hasExplicit = array_key_exists('latestMembersList', $data) || array_key_exists('latestMembers', $data);
        $latestMembers = $data['latestMembersList'] ?? $data['latestMembers'] ?? ($data['forumStats']['latest_members'] ?? []);
        if (!$hasExplicit && empty($latestMembers)) {
            $container = Container::getInstance();
            $isRuntimeHttp = !defined('PHPUNIT_COMPOSER_INSTALL')
                && !defined('__PHPUNIT_PHAR__')
                && ((string)($_ENV['APP_ENV'] ?? getenv('APP_ENV') ?: 'production')) !== 'testing';

            if ($isRuntimeHttp && $container !== null && $container->has(\App\Cache\HybridCacheManager::class)) {
                try {
                    $cached = $container->get(\App\Cache\HybridCacheManager::class)->get('widget:latest_members_12');
                    if (is_array($cached) && !empty($cached)) {
                        $latestMembers = $cached;
                    }
                } catch (\Throwable) {
                    $latestMembers = [];
                }
            }

            if (empty($latestMembers) && $container !== null && $container->has(UserRepositoryInterface::class)) {
                try {
                    $uRepo = $container->get(UserRepositoryInterface::class);
                    $latestMembers = method_exists($uRepo, 'findLatest')
                        ? $uRepo->findLatest(12)
                        : $uRepo->findBy(['is_active' => 1], ['created_at' => 'DESC'], 12);
                    if ($isRuntimeHttp && is_array($latestMembers) && !empty($latestMembers) && $container->has(\App\Cache\HybridCacheManager::class)) {
                        $container->get(\App\Cache\HybridCacheManager::class)->set('widget:latest_members_12', $latestMembers, 60, ['users', 'forum_stats']);
                    }
                } catch (\Throwable) {
                    $latestMembers = [];
                }
            }
        }
        $latestMembers = is_array($latestMembers) ? $latestMembers : [];
        $data['latestMembers'] = $latestMembers;
        $data['latestMembersList'] = $latestMembers;
        $data['displayedMembers'] = array_slice($latestMembers, 0, 8);
        $data['remainingCount'] = max(0, count($latestMembers) - 8);
        return $data;
    }

    private static function composeSidebarNewMembers(array $data): array
    {
        $hasExplicit = array_key_exists('newMembersList', $data) || array_key_exists('newMembers', $data);
        $newMembersList = $data['newMembersList'] ?? $data['newMembers'] ?? $data['latestMembers'] ?? [];
        if (!$hasExplicit && empty($newMembersList)) {
            $container = Container::getInstance();
            if ($container !== null && $container->has(UserRepositoryInterface::class)) {
                try {
                    $uRepo = $container->get(UserRepositoryInterface::class);
                    $newMembersList = method_exists($uRepo, 'findLatest')
                        ? $uRepo->findLatest(8)
                        : $uRepo->findBy(['is_active' => 1], ['created_at' => 'DESC'], 8);
                } catch (\Throwable) {
                    $newMembersList = [];
                }
            }
        }
        $data['newMembersList'] = is_array($newMembersList) ? $newMembersList : [];
        return $data;
    }

    private static function composeSidebarProfilePosts(array $data): array
    {
        $hasExplicit = array_key_exists('profilePostsList', $data) || array_key_exists('profilePosts', $data) || array_key_exists('recentPosts', $data);
        $profilePostsList = $data['profilePostsList'] ?? $data['profilePosts'] ?? $data['recentPosts'] ?? [];
        if (!$hasExplicit && empty($profilePostsList)) {
            $container = Container::getInstance();
            if ($container !== null) {
                try {
                    if ($container->has(PostRepositoryInterface::class)) {
                        $postRepo = $container->get(PostRepositoryInterface::class);
                        $rawPosts = method_exists($postRepo, 'findLatest')
                            ? $postRepo->findLatest(5)
                            : $postRepo->findBy([], ['created_at' => 'DESC'], 5);
                        $userRepo = $container->has(UserRepositoryInterface::class) ? $container->get(UserRepositoryInterface::class) : null;
                        foreach ($rawPosts as $rp) {
                            $authorId = (int)($rp->user_id ?? 0);
                            $authorObj = ($userRepo !== null && $authorId > 0)
                                ? (method_exists($userRepo, 'findById') ? $userRepo->findById($authorId) : $userRepo->find($authorId))
                                : null;
                            $profilePostsList[] = [
                                'id' => $rp->id ?? 0,
                                'user_id' => $authorId,
                                'sender_id' => $authorId,
                                'thread_id' => $rp->thread_id ?? 0,
                                'author_username' => $authorObj->username ?? __('threads.anonymous_author'),
                                'author_avatar' => $authorObj->avatar ?? null,
                                'content' => $rp->content ?? '',
                                'created_at' => $rp->created_at ?? '',
                            ];
                        }
                    } elseif ($container->has(ThreadRepositoryInterface::class)) {
                        $thRepo = $container->get(ThreadRepositoryInterface::class);
                        $profilePostsList = method_exists($thRepo, 'findLatest')
                            ? $thRepo->findLatest(4)
                            : $thRepo->findBy([], ['created_at' => 'DESC'], 4);
                    }
                } catch (\Throwable) {
                    $profilePostsList = [];
                }
            }
        }
        $data['profilePostsList'] = is_array($profilePostsList) ? $profilePostsList : [];
        return $data;
    }

    private static function composeSidebarRecentPosts(array $data): array
    {
        $hasExplicit = array_key_exists('recentPostsList', $data) || array_key_exists('recentPosts', $data) || array_key_exists('latestThreads', $data);
        $recentPostsList = $data['recentPostsList'] ?? $data['recentPosts'] ?? $data['latestThreads'] ?? [];
        $container = Container::getInstance();
        if (!$hasExplicit && empty($recentPostsList) && $container !== null && $container->has(ThreadRepositoryInterface::class)) {
            try {
                $thRepo = $container->get(ThreadRepositoryInterface::class);
                $recentPostsList = method_exists($thRepo, 'findLatest')
                    ? $thRepo->findLatest(5)
                    : $thRepo->findBy([], ['created_at' => 'DESC'], 5);
            } catch (\Throwable) {
                $recentPostsList = [];
            }
        }
        if (!empty($recentPostsList) && $container !== null && $container->has(UserRepositoryInterface::class)) {
            try {
                $userRepo = $container->get(UserRepositoryInterface::class);
                foreach ($recentPostsList as &$item) {
                    if (is_object($item) && empty($item->author_name) && empty($item->username) && !empty($item->user_id)) {
                        $uid = (int)$item->user_id;
                        $u = method_exists($userRepo, 'findById') ? $userRepo->findById($uid) : $userRepo->find($uid);
                        if ($u !== null) {
                            $uname = (string)($u->username ?? '');
                            $item->author_username = $uname;
                            $item->author_name = $uname;
                            $item->username = $uname;
                            $item->author_avatar = $u->avatar ?? null;
                        }
                    }
                }
                unset($item);
            } catch (\Throwable $e) {
                unset($e);
            }
        }
        $data['recentPostsList'] = is_array($recentPostsList) ? $recentPostsList : [];
        return $data;
    }

    private static function composeSidebarTrending(array $data): array
    {
        $hasExplicit = array_key_exists('trendingThreadsList', $data) || array_key_exists('trendingThreads', $data) || array_key_exists('popularThreads', $data) || array_key_exists('threads', $data);
        $trendingThreadsList = $data['trendingThreadsList'] ?? $data['trendingThreads'] ?? $data['popularThreads'] ?? $data['threads'] ?? [];
        if (!$hasExplicit && empty($trendingThreadsList)) {
            $container = Container::getInstance();
            if ($container !== null && $container->has(ThreadRepositoryInterface::class)) {
                try {
                    $thRepo = $container->get(ThreadRepositoryInterface::class);
                    $trendingThreadsList = method_exists($thRepo, 'findPopular')
                        ? $thRepo->findPopular(5)
                        : $thRepo->findBy([], ['views' => 'DESC', 'created_at' => 'DESC'], 5);
                } catch (\Throwable) {
                    $trendingThreadsList = [];
                }
            }
        }
        $data['trendingThreadsList'] = is_array($trendingThreadsList) ? $trendingThreadsList : [];
        $data['badgeColors'] = [
            1 => 'sidebar-trending-badge--1',
            2 => 'sidebar-trending-badge--2',
            3 => 'sidebar-trending-badge--3',
        ];
        return $data;
    }

    private static function composeFeedWidget(array $data): array
    {
        $items = $data['feedItems'] ?? null;
        if ($items === null) {
            $container = Container::getInstance();
            if ($container !== null && $container->has(DiscoveryFeedQueryService::class)) {
                try {
                    $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
                    $feed = $container->get(DiscoveryFeedQueryService::class)->getPopularFeed($userId, 1, 5);
                    $items = $feed['items'] ?? [];
                } catch (\Throwable) {
                    $items = [];
                }
            }
        }
        $data['items'] = is_array($items) ? $items : [];
        if (!isset($data['discoverUrl'])) {
            $data['discoverUrl'] = function_exists('route_path') ? (string)route_path('discovery.index') : '/discover';
        }
        return $data;
    }
}
