<?php

declare(strict_types=1);

namespace App\Application\Services;

use Psr\SimpleCache\CacheInterface;
use App\Database\EntityManager;

class CachedForumStatsService
{
    private CacheInterface $cache;
    private EntityManager $em;

    public function __construct(CacheInterface $cache, EntityManager $em)
    {
        $this->cache = $cache;
        $this->em = $em;
    }

    public function getForumStats(): array
    {
        $cacheKey = 'forum_stats_aggregate';
        $cached = $this->cache->get($cacheKey);

        if ($cached !== null && is_array($cached)) {
            return $cached;
        }

        $pdo = $this->em->getConnection()->getPdo();
        $stmt1 = $pdo->query("SELECT COUNT(*) FROM threads");
        $threadCount = $stmt1 !== false ? (int)$stmt1->fetchColumn() : 0;
        $stmt2 = $pdo->query("SELECT COUNT(*) FROM posts");
        $postCount = $stmt2 !== false ? (int)$stmt2->fetchColumn() : 0;
        $stmt3 = $pdo->query("SELECT COUNT(*) FROM users");
        $userCount = $stmt3 !== false ? (int)$stmt3->fetchColumn() : 0;

        $stats = [
            'total_threads' => $threadCount,
            'total_posts' => $postCount,
            'total_users' => $userCount,
            'generated_at' => time(),
        ];

        $this->cache->set($cacheKey, $stats, 300);

        return $stats;
    }

    public function invalidateStats(): void
    {
        $this->cache->delete('forum_stats_aggregate');
    }
}
