<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Domain\Entities\UserPrivacySetting;
use App\Domain\Repositories\PostbitAuthorStatsRepositoryInterface;
use PDO;
use Throwable;

final class DatabasePostbitAuthorStatsRepository implements PostbitAuthorStatsRepositoryInterface
{
    private null|PDO|MemoryPdo $pdo;

    public function __construct(null|PDO|MemoryPdo $pdo = null)
    {
        $this->pdo = $pdo;
    }

    private function getPdo(): null|PDO|MemoryPdo
    {
        if ($this->pdo !== null) {
            return $this->pdo;
        }

        try {
            $shared = Connection::getSharedInstance();
            if ($shared !== null) {
                return $shared->getPdo();
            }
            if (function_exists('app') && app()->has(Connection::class)) {
                return app(Connection::class)->getPdo();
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

        $pdo = $this->getPdo();
        $result = [];
        foreach ($authorIds as $authorId) {
            $result[$authorId] = [
                'user_id' => $authorId,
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

        if ($pdo === null) {
            return $result;
        }

        $placeholders = implode(',', array_fill(0, count($authorIds), '?'));

        $privacyMap = $this->fetchPrivacySettings($pdo, $authorIds, $placeholders);
        $friendsMap = ($viewerUserId > 0) ? $this->fetchFriendships($pdo, $viewerUserId, $authorIds, $placeholders) : [];
        $malMap = $this->fetchMalProfiles($pdo, $authorIds, $placeholders);
        $customListsMap = $this->fetchCustomListsCount($pdo, $authorIds, $placeholders, $viewerUserId, $viewerHasBypassPermission);
        $tierListsMap = $this->fetchTierListsCount($pdo, $authorIds, $placeholders, $viewerUserId, $viewerHasBypassPermission);
        $bookmarksMap = $this->fetchBookmarksCount($pdo, $authorIds, $placeholders);

        foreach ($authorIds as $authorId) {
            $isSelf = $viewerUserId > 0 && $viewerUserId === $authorId;
            $isFriend = isset($friendsMap[$authorId]);
            $privacy = $privacyMap[$authorId] ?? new UserPrivacySetting(['user_id' => $authorId]);
            $canView = $privacy->canViewProfile($isFriend, $isSelf, $viewerHasBypassPermission);

            $mal = $malMap[$authorId] ?? null;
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

    private function fetchPrivacySettings(PDO|MemoryPdo $pdo, array $authorIds, string $placeholders): array
    {
        $map = [];
        try {
            $stmt = $pdo->prepare("SELECT user_id, profile_visibility, dm_privacy, birthday_visibility, friends_visibility, show_profile_visitors FROM user_privacy_settings WHERE user_id IN ({$placeholders})");
            $stmt->execute($authorIds);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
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

    private function fetchFriendships(PDO|MemoryPdo $pdo, int $viewerUserId, array $authorIds, string $placeholders): array
    {
        $map = [];
        try {
            $stmt = $pdo->prepare("SELECT requester_id, addressee_id FROM user_friendships WHERE status = 1 AND ((requester_id = ? AND addressee_id IN ({$placeholders})) OR (addressee_id = ? AND requester_id IN ({$placeholders})))");
            $params = array_merge([$viewerUserId], $authorIds, [$viewerUserId], $authorIds);
            $stmt->execute($params);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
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

    private function fetchMalProfiles(PDO|MemoryPdo $pdo, array $authorIds, string $placeholders): array
    {
        $map = [];
        try {
            $stmt = $pdo->prepare("SELECT user_id, anime_count, manga_count, mean_score FROM mal_user_profiles WHERE user_id IN ({$placeholders})");
            $stmt->execute($authorIds);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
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

    private function fetchCustomListsCount(PDO|MemoryPdo $pdo, array $authorIds, string $placeholders, int $viewerUserId, bool $viewerHasBypassPermission): array
    {
        $map = [];
        try {
            $whereVisibility = $viewerHasBypassPermission ? "" : "AND (visibility = 'public' OR user_id = " . (int)$viewerUserId . ")";
            $stmt = $pdo->prepare("SELECT user_id, COUNT(*) as cnt FROM media_custom_lists WHERE user_id IN ({$placeholders}) {$whereVisibility} GROUP BY user_id");
            $stmt->execute($authorIds);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $map[(int)$row['user_id']] = (int)$row['cnt'];
            }
        } catch (Throwable) {
            return [];
        }
        return $map;
    }

    private function fetchTierListsCount(PDO|MemoryPdo $pdo, array $authorIds, string $placeholders, int $viewerUserId, bool $viewerHasBypassPermission): array
    {
        $map = [];
        try {
            $whereVisibility = $viewerHasBypassPermission ? "" : "AND (visibility = 'public' OR user_id = " . (int)$viewerUserId . ")";
            $stmt = $pdo->prepare("SELECT user_id, COUNT(*) as cnt FROM media_tier_lists WHERE user_id IN ({$placeholders}) {$whereVisibility} GROUP BY user_id");
            $stmt->execute($authorIds);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $map[(int)$row['user_id']] = (int)$row['cnt'];
            }
        } catch (Throwable) {
            return [];
        }
        return $map;
    }

    private function fetchBookmarksCount(PDO|MemoryPdo $pdo, array $authorIds, string $placeholders): array
    {
        $map = [];
        try {
            $stmt = $pdo->prepare("SELECT user_id, COUNT(*) as cnt FROM bookmark_collections WHERE user_id IN ({$placeholders}) GROUP BY user_id");
            $stmt->execute($authorIds);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $map[(int)$row['user_id']] = (int)$row['cnt'];
            }
        } catch (Throwable) {
            return [];
        }
        return $map;
    }
}
