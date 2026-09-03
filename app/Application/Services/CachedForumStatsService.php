<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use Psr\SimpleCache\CacheInterface;

class CachedForumStatsService
{
    private CacheInterface $cache;
    private EntityStoreInterface $em;

    public function __construct(CacheInterface $cache, EntityStoreInterface $em)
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

        $threadCount = $this->em->count(Thread::class);
        $postCount = $this->em->count(Post::class);
        $userCount = $this->em->count(User::class);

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
