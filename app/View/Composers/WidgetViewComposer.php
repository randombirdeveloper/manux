<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Core\Container;
use App\Domain\Repositories\ThreadRepositoryInterface;
use App\Domain\Repositories\UserRepositoryInterface;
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
        $onlineMembersList = $data['onlineUsers'] ?? [];
        if (empty($onlineMembersList)) {
            $container = Container::getInstance();
            if ($container !== null && $container->has(UserRepositoryInterface::class)) {
                try {
                    $onlineMembersList = $container->get(UserRepositoryInterface::class)->findLatest(8);
                } catch (\Throwable) {
                    $onlineMembersList = [];
                }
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
            if ($container !== null && $container->has(UserRepositoryInterface::class)) {
                try {
                    $latestMembers = $container->get(UserRepositoryInterface::class)->findLatest(12);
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
        $hasExplicit = array_key_exists('newMembersList', $data) || array_key_exists('newMembers', $data) || array_key_exists('latestMembers', $data);
        $newMembersList = $data['newMembersList'] ?? $data['newMembers'] ?? $data['latestMembers'] ?? [];
        if (!$hasExplicit && empty($newMembersList)) {
            $container = Container::getInstance();
            if ($container !== null && $container->has(UserRepositoryInterface::class)) {
                try {
                    $newMembersList = $container->get(UserRepositoryInterface::class)->findLatest(8);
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
                        $rawPosts = $container->get(PostRepositoryInterface::class)->findLatest(5);
                        $userRepo = $container->has(UserRepositoryInterface::class) ? $container->get(UserRepositoryInterface::class) : null;
                        foreach ($rawPosts as $rp) {
                            $authorId = (int)($rp->user_id ?? 0);
                            $authorObj = ($userRepo !== null && $authorId > 0) ? $userRepo->findById($authorId) : null;
                            $profilePostsList[] = [
                                'id' => $rp->id ?? 0,
                                'thread_id' => $rp->thread_id ?? 0,
                                'author_username' => $authorObj->username ?? __('threads.anonymous_author'),
                                'author_avatar' => $authorObj->avatar ?? null,
                                'content' => $rp->content ?? '',
                                'created_at' => $rp->created_at ?? '',
                            ];
                        }
                    } elseif ($container->has(ThreadRepositoryInterface::class)) {
                        $profilePostsList = $container->get(ThreadRepositoryInterface::class)->findLatest(4);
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
                $recentPostsList = $container->get(ThreadRepositoryInterface::class)->findLatest(5);
            } catch (\Throwable) {
                $recentPostsList = [];
            }
        }
        if (!empty($recentPostsList) && $container !== null && $container->has(UserRepositoryInterface::class)) {
            try {
                $userRepo = $container->get(UserRepositoryInterface::class);
                foreach ($recentPostsList as &$item) {
                    if (is_object($item) && empty($item->author_username) && !empty($item->user_id)) {
                        $u = $userRepo->findById((int)$item->user_id);
                        if ($u !== null) {
                            $item->author_username = $u->username ?? '';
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
        $hasExplicit = array_key_exists('trendingThreadsList', $data) || array_key_exists('trendingThreads', $data) || array_key_exists('popularThreads', $data);
        $trendingThreadsList = $data['trendingThreadsList'] ?? $data['trendingThreads'] ?? $data['popularThreads'] ?? $data['threads'] ?? [];
        if (!$hasExplicit && empty($trendingThreadsList)) {
            $container = Container::getInstance();
            if ($container !== null && $container->has(ThreadRepositoryInterface::class)) {
                try {
                    $trendingThreadsList = $container->get(ThreadRepositoryInterface::class)->findPopular(5);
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
        return $data;
    }
}
