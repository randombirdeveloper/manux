<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Domain\Entities\UserPrivacySetting;
use App\Domain\Repositories\PostbitAuthorStatsRepositoryInterface;
use PDO;
use Throwable;

final class DatabasePostbitAuthorStatsRepository implements PostbitAuthorStatsRepositoryInterface
{
    private null|PDO|MemoryPdo|Connection $connection;

    public function __construct(null|PDO|MemoryPdo|Connection $connection = null)
    {
        $this->connection = $connection;
    }

    private function getConnection(): null|PDO|MemoryPdo|Connection
    {
        if ($this->connection !== null) {
            return $this->connection;
        }

        try {
            $shared = Connection::getSharedInstance();
            if ($shared !== null) {
                return $shared;
            }
            if (function_exists('app') && app()->has(Connection::class)) {
                return app(Connection::class);
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    public function fetchAuthorStatsBatch(array $authorIds, int $viewerUserId = 0, bool $viewerHasBypassPermission = false): array
    {
        $authorIds = array_values(array_unique(array_filter(array_map('intval', $authorIds))));
        if (empty($authorIds)) {
            return [];
        }

        $conn = $this->getConnection();
        $result = [];
        foreach ($authorIds as $authorId) {
            $result[$authorId] = [
                'user_id' => $authorId,
                'posts_count' => 0,
                'anime_count' => 0,
                'manga_count' => 0,
                'mean_score' => 0.0,
                'custom_lists_count' => 0,
                'tier_lists_count' => 0,
                'bookmarks_count' => 0,
                'can_view_stats' => true,
                'has_media_stats' => false,
                'has_list_stats' => false,
            ];
        }

        if ($conn === null) {
            return $result;
        }

        $postsCountMap = $this->fetchPostsCount($conn, $authorIds);
        $privacyMap = $this->fetchPrivacySettings($conn, $authorIds);
        $friendsMap = ($viewerUserId > 0) ? $this->fetchFriendships($conn, $viewerUserId, $authorIds) : [];
        $malMap = $this->fetchMalProfiles($conn, $authorIds);
        $customListsMap = $this->fetchCustomListsCount($conn, $authorIds, $viewerUserId, $viewerHasBypassPermission);
        $tierListsMap = $this->fetchTierListsCount($conn, $authorIds, $viewerUserId, $viewerHasBypassPermission);
        $bookmarksMap = $this->fetchBookmarksCount($conn, $authorIds);

        foreach ($authorIds as $authorId) {
            $isSelf = $viewerUserId > 0 && $viewerUserId === $authorId;
            $isFriend = isset($friendsMap[$authorId]);
            $privacy = $privacyMap[$authorId] ?? new UserPrivacySetting(['user_id' => $authorId]);
            $canView = $privacy->canViewProfile($isFriend, $isSelf, $viewerHasBypassPermission);

            $mal = $malMap[$authorId] ?? null;
            $postsCount = (int)($postsCountMap[$authorId] ?? 0);
            $animeCount = (int)($mal['anime_count'] ?? 0);
            $mangaCount = (int)($mal['manga_count'] ?? 0);
            $meanScore = (float)($mal['mean_score'] ?? 0.0);
            $customListsCount = (int)($customListsMap[$authorId] ?? 0);
            $tierListsCount = (int)($tierListsMap[$authorId] ?? 0);
            $bookmarksCount = (int)($bookmarksMap[$authorId] ?? 0);

            $hasMedia = ($animeCount > 0 || $mangaCount > 0 || $meanScore > 0.0);
            $hasLists = ($customListsCount > 0 || $tierListsCount > 0 || $bookmarksCount > 0);

            $result[$authorId] = [
                'user_id' => $authorId,
                'posts_count' => $postsCount,
                'anime_count' => $animeCount,
                'manga_count' => $mangaCount,
                'mean_score' => $meanScore,
                'custom_lists_count' => $customListsCount,
                'tier_lists_count' => $tierListsCount,
                'bookmarks_count' => $bookmarksCount,
                'can_view_stats' => $canView,
                'has_media_stats' => $hasMedia,
                'has_list_stats' => $hasLists,
            ];
        }

        return $result;
    }

    private function fetchPostsCount(PDO|MemoryPdo|Connection $conn, array $authorIds): array
    {
        $map = [];
        try {
            $rows = (new QueryBuilder($conn))
                ->table('posts')
                ->select('user_id', QueryBuilder::raw('COUNT(*) as cnt'))
                ->whereIn('user_id', $authorIds)
                ->whereNull('deleted_at')
                ->groupBy('user_id')
                ->get();
            foreach ($rows as $row) {
                $map[(int)$row['user_id']] = (int)$row['cnt'];
            }
        } catch (Throwable) {
            return [];
        }
        return $map;
    }

    private function fetchPrivacySettings(PDO|MemoryPdo|Connection $conn, array $authorIds): array
    {
        $map = [];
        try {
            $rows = (new QueryBuilder($conn))
                ->table('user_privacy_settings')
                ->select('user_id', 'profile_visibility', 'dm_privacy', 'birthday_visibility', 'friends_visibility', 'show_profile_visitors')
                ->whereIn('user_id', $authorIds)
                ->get();

            foreach ($rows as $row) {
                $uid = (int)$row['user_id'];
                $map[$uid] = new UserPrivacySetting([
                    'user_id' => $uid,
                    'profile_visibility' => (string)($row['profile_visibility'] ?? UserPrivacySetting::PRIVACY_EVERYONE),
                    'dm_privacy' => (string)($row['dm_privacy'] ?? UserPrivacySetting::PRIVACY_EVERYONE),
                    'birthday_visibility' => (string)($row['birthday_visibility'] ?? UserPrivacySetting::PRIVACY_EVERYONE),
                    'friends_visibility' => (string)($row['friends_visibility'] ?? UserPrivacySetting::PRIVACY_EVERYONE),
                    'show_profile_visitors' => (int)($row['show_profile_visitors'] ?? 1),
                ]);
            }
        } catch (Throwable) {
            return [];
        }
        return $map;
    }

    private function fetchFriendships(PDO|MemoryPdo|Connection $conn, int $viewerUserId, array $authorIds): array
    {
        $map = [];
        try {
            $rows = (new QueryBuilder($conn))
                ->table('user_friendships')
                ->select('requester_id', 'addressee_id')
                ->where('status', 1)
                ->where(function (QueryBuilder $q) use ($viewerUserId, $authorIds) {
                    $q->where(function (QueryBuilder $q1) use ($viewerUserId, $authorIds) {
                        $q1->where('requester_id', $viewerUserId)
                           ->whereIn('addressee_id', $authorIds);
                    })->orWhere(function (QueryBuilder $q2) use ($viewerUserId, $authorIds) {
                        $q2->where('addressee_id', $viewerUserId)
                           ->whereIn('requester_id', $authorIds);
                    });
                })
                ->get();

            foreach ($rows as $row) {
                $req = (int)$row['requester_id'];
                $add = (int)$row['addressee_id'];
                $other = ($req === $viewerUserId) ? $add : $req;
                $map[$other] = true;
            }
        } catch (Throwable) {
            return [];
        }
        return $map;
    }

    private function fetchMalProfiles(PDO|MemoryPdo|Connection $conn, array $authorIds): array
    {
        $map = [];
        try {
            $rows = (new QueryBuilder($conn))
                ->table('mal_user_profiles')
                ->select('user_id', 'anime_count', 'manga_count', 'mean_score')
                ->whereIn('user_id', $authorIds)
                ->get();

            foreach ($rows as $row) {
                $uid = (int)$row['user_id'];
                $map[$uid] = [
                    'anime_count' => (int)($row['anime_count'] ?? 0),
                    'manga_count' => (int)($row['manga_count'] ?? 0),
                    'mean_score' => (float)($row['mean_score'] ?? 0.0),
                ];
            }
        } catch (Throwable) {
            return [];
        }
        return $map;
    }

    private function fetchCustomListsCount(PDO|MemoryPdo|Connection $conn, array $authorIds, int $viewerUserId, bool $viewerHasBypassPermission): array
    {
        $map = [];
        try {
            $qb = (new QueryBuilder($conn))
                ->table('media_custom_lists')
                ->select('user_id', QueryBuilder::raw('COUNT(*) as cnt'))
                ->whereIn('user_id', $authorIds);

            if (!$viewerHasBypassPermission) {
                $qb->where(function (QueryBuilder $q) use ($viewerUserId) {
                    $q->where('visibility', 'public')
                      ->orWhere('user_id', $viewerUserId);
                });
            }

            $rows = $qb->groupBy('user_id')->get();

            foreach ($rows as $row) {
                $map[(int)$row['user_id']] = (int)$row['cnt'];
            }
        } catch (Throwable) {
            return [];
        }
        return $map;
    }

    private function fetchTierListsCount(PDO|MemoryPdo|Connection $conn, array $authorIds, int $viewerUserId, bool $viewerHasBypassPermission): array
    {
        $map = [];
        try {
            $qb = (new QueryBuilder($conn))
                ->table('media_tier_lists')
                ->select('user_id', QueryBuilder::raw('COUNT(*) as cnt'))
                ->whereIn('user_id', $authorIds);

            if (!$viewerHasBypassPermission) {
                $qb->where(function (QueryBuilder $q) use ($viewerUserId) {
                    $q->where('visibility', 'public')
                      ->orWhere('user_id', $viewerUserId);
                });
            }

            $rows = $qb->groupBy('user_id')->get();

            foreach ($rows as $row) {
                $map[(int)$row['user_id']] = (int)$row['cnt'];
            }
        } catch (Throwable) {
            return [];
        }
        return $map;
    }

    private function fetchBookmarksCount(PDO|MemoryPdo|Connection $conn, array $authorIds): array
    {
        $map = [];
        try {
            $rows = (new QueryBuilder($conn))
                ->table('bookmark_collections')
                ->select('user_id', QueryBuilder::raw('COUNT(*) as cnt'))
                ->whereIn('user_id', $authorIds)
                ->groupBy('user_id')
                ->get();

            foreach ($rows as $row) {
                $map[(int)$row['user_id']] = (int)$row['cnt'];
            }
        } catch (Throwable) {
            return [];
        }
        return $map;
    }
}
