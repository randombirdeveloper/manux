<?php

declare(strict_types=1);

namespace App\Application\Services;

use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use Psr\SimpleCache\CacheInterface;

class CachedForumStatsService
{
    private CacheInterface $cache;
    private ThreadRepositoryInterface $threads;
    private PostRepositoryInterface $posts;
    private UserRepositoryInterface $users;

    public function __construct(
        CacheInterface $cache,
        ThreadRepositoryInterface $threads,
        PostRepositoryInterface $posts,
        UserRepositoryInterface $users
    ) {
        $this->cache = $cache;
        $this->threads = $threads;
        $this->posts = $posts;
        $this->users = $users;
    }

    public function getForumStats(): array
    {
        $cacheKey = 'forum_stats_aggregate';
        $cached = $this->cache->get($cacheKey);

        if ($cached !== null && is_array($cached)) {
            return $cached;
        }

        $threadCount = $this->threads->count();
        $postCount = $this->posts->count();
        $userCount = $this->users->count();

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
