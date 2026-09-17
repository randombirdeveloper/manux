<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Application\Services;

use App\Cache\HybridCacheManager;
use App\Plugins\BlogPlugin\Domain\Entities\BlogPost;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogCategoryRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRevisionRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogStatsRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogTagRepositoryInterface;

class BlogStatsService
{
    public function __construct(
        private readonly BlogStatsRepositoryInterface $statsRepo,
        private readonly BlogPostRepositoryInterface $postRepo,
        private readonly BlogPostRevisionRepositoryInterface $revisionRepo,
        private readonly ?BlogCategoryRepositoryInterface $categoryRepo = null,
        private readonly ?BlogTagRepositoryInterface $tagRepo = null
    ) {}

    public function recordPostView(int $postId, string $ipAddress, string $tenantId = 'default'): bool
    {
        $sessionKey = 'blog_view_' . $postId . '_' . date('Y-m-d');
        if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION[$sessionKey])) {
            return false;
        }

        $recorded = $this->statsRepo->recordView($tenantId, $postId, $ipAddress);

        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION[$sessionKey] = true;
        }

        return $recorded;
    }

    public function getPopularPosts(string $tenantId = 'default', int $limit = 5, int|string $period = 30): array
    {
        [$days, $periodKey] = $this->normalizePeriod($period);
        $limit = max(1, min(50, $limit));

        $cacheKey = "blog_popular_{$tenantId}_{$periodKey}_{$limit}";
        $cache = $this->getCacheManager();

        if ($cache !== null) {
            $cached = $this->getCachedPopularPosts($cache, $cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $posts = $this->postRepo->getPopular($tenantId, $limit, $days);
        $this->eagerLoadRelations($posts);

        if ($cache !== null) {
            $this->storeCachedPopularPosts($cache, $cacheKey, $posts);
        }

        return $posts;
    }

    public function invalidateCache(): void
    {
        $cache = $this->getCacheManager();
        if ($cache !== null) {
            if (method_exists($cache, 'flushTags')) {
                $cache->flushTags(['blog_popular', 'blog']);
            } elseif (method_exists($cache, 'tags')) {
                $cache->tags(['blog_popular', 'blog'])->clear();
            }
        }
    }

    public function getPostStats(int $postId, string $tenantId = 'default', int $days = 30): array
    {
        return $this->statsRepo->getDailyStats($tenantId, $postId, $days);
    }

    public function getTotalViews(string $tenantId = 'default'): int
    {
        return $this->statsRepo->getTotalViews($tenantId);
    }

    private function normalizePeriod(int|string $period): array
    {
        if (is_string($period)) {
            $normalized = strtolower(trim($period));
            if ($normalized === '7d' || $normalized === '7') {
                return [7, '7d'];
            }
            if ($normalized === 'all' || $normalized === 'all_time' || $normalized === '0') {
                return [0, 'all'];
            }
            return [30, '30d'];
        }

        if ($period === 7) {
            return [7, '7d'];
        }
        if ($period <= 0) {
            return [0, 'all'];
        }

        return [30, '30d'];
    }

    private function getCachedPopularPosts(HybridCacheManager $cache, string $cacheKey): ?array
    {
        if (method_exists($cache, 'tags')) {
            $cached = $cache->tags(['blog_popular', 'blog'])->get($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $cached = $cache->get($cacheKey);
        return is_array($cached) ? $cached : null;
    }

    private function storeCachedPopularPosts(HybridCacheManager $cache, string $cacheKey, array $posts): void
    {
        if (method_exists($cache, 'tags')) {
            $cache->tags(['blog_popular', 'blog'])->set($cacheKey, $posts, 300);
            return;
        }

        $cache->set($cacheKey, $posts, 300);
    }

    private function eagerLoadRelations(array $posts): void
    {
        if (empty($posts)) {
            return;
        }

        $revIds = [];
        $authorIds = [];

        foreach ($posts as $post) {
            if (!$post instanceof BlogPost) {
                continue;
            }
            $revId = $post->getLiveRevisionId() ?? $post->getPublishedRevisionId() ?? $post->getCurrentRevisionId();
            if ($revId !== null) {
                $revIds[$revId] = $revId;
            }
            $authorIds[$post->getAuthorId()] = $post->getAuthorId();
        }

        $revisions = !empty($revIds) ? $this->revisionRepo->findByIds(array_values($revIds)) : [];
        if (empty($revisions) && !empty($revIds)) {
            foreach ($revIds as $revId) {
                $rev = $this->revisionRepo->findById($revId);
                if ($rev !== null && $rev->getId() !== null) {
                    $revisions[$rev->getId()] = $rev;
                }
            }
        }

        $allCategoryIds = [];
        $allTagIds = [];
        $revCatMap = [];
        $revTagMap = [];

        foreach ($revIds as $revId) {
            $cids = $this->revisionRepo->getCategoryIds($revId);
            $tids = $this->revisionRepo->getTagIds($revId);
            $revCatMap[$revId] = $cids;
            $revTagMap[$revId] = $tids;
            foreach ($cids as $cid) {
                $allCategoryIds[$cid] = $cid;
            }
            foreach ($tids as $tid) {
                $allTagIds[$tid] = $tid;
            }
        }

        $categoriesById = [];
        if ($this->categoryRepo !== null && !empty($allCategoryIds)) {
            $categoriesById = $this->categoryRepo->findByIds(array_values($allCategoryIds));
        }

        $tagsById = [];
        if ($this->tagRepo !== null && !empty($allTagIds)) {
            $tagsById = $this->tagRepo->findByIds(array_values($allTagIds));
        }

        $authorsById = $this->fetchUsersData(array_values($authorIds));

        foreach ($posts as $post) {
            if (!$post instanceof BlogPost) {
                continue;
            }
            $revId = $post->getLiveRevisionId() ?? $post->getPublishedRevisionId() ?? $post->getCurrentRevisionId();
            if ($revId !== null && isset($revisions[$revId])) {
                $rev = $revisions[$revId];
                $post->setCurrentRevision($rev);
                $post->setLiveRevision($rev);

                $postCats = [];
                foreach ($revCatMap[$revId] ?? [] as $cid) {
                    if (isset($categoriesById[$cid])) {
                        $postCats[] = $categoriesById[$cid];
                    }
                }
                $post->setCategories($postCats);

                $postTags = [];
                foreach ($revTagMap[$revId] ?? [] as $tid) {
                    if (isset($tagsById[$tid])) {
                        $postTags[] = $tagsById[$tid];
                    }
                }
                $post->setTags($postTags);
            }

            if (isset($authorsById[$post->getAuthorId()])) {
                $post->setAuthorData($authorsById[$post->getAuthorId()]);
            }
        }
    }

    private function fetchUsersData(array $userIds): array
    {
        $userIds = array_values(array_filter(array_map('intval', $userIds), fn($id) => $id > 0));
        if (empty($userIds)) {
            return [];
        }

        $users = function_exists('app') && app()->has(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class)
            ? app(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class)
            : null;

        $results = [];
        if ($users !== null) {
            foreach ($userIds as $uid) {
                $u = $users->find($uid);
                if ($u !== null) {
                    $results[$uid] = [
                        'id' => method_exists($u, 'getId') ? $u->getId() : (int)($u->id ?? $uid),
                        'username' => method_exists($u, 'getUsername') ? $u->getUsername() : (string)($u->username ?? ''),
                        'avatar' => method_exists($u, 'getAvatar') ? $u->getAvatar() : ($u->avatar ?? null),
                    ];
                }
            }
        }

        return $results;
    }

    private function getCacheManager(): ?HybridCacheManager
    {
        if (function_exists('app') && app()->has(HybridCacheManager::class)) {
            return app(HybridCacheManager::class);
        }
        return null;
    }
}
