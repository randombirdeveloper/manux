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

        $threadCount = (int)$this->em->getConnection()->query("SELECT COUNT(*) FROM threads")->fetchColumn();
        $postCount = (int)$this->em->getConnection()->query("SELECT COUNT(*) FROM posts")->fetchColumn();
        $userCount = (int)$this->em->getConnection()->query("SELECT COUNT(*) FROM users")->fetchColumn();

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
