<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\Expression;
use App\Database\Query\JoinClause;
use App\Database\Query\QueryBuilder;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogStatsRepositoryInterface;
use PDO;

class PdoBlogStatsRepository implements BlogStatsRepositoryInterface
{
    private Connection|PDO|MemoryPdo $connection;

    public function __construct(?Connection $connection = null, PDO|MemoryPdo|null $pdo = null)
    {
        if ($pdo !== null) {
            $this->connection = $pdo;
        } elseif ($connection !== null) {
            $this->connection = $connection;
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->connection = app(Connection::class);
        } else {
            $this->connection = new Connection();
        }
    }

    public function recordView(string $tenantId, int $postId, string $ipAddress): bool
    {
        $today = date('Y-m-d');
        $now = date('Y-m-d H:i:s');

        $existing = (new QueryBuilder($this->connection))
            ->table('blog_post_daily_stats')
            ->select('id', 'views_count', 'unique_ips')
            ->where('tenant_id', $tenantId)
            ->where('post_id', $postId)
            ->where('stat_date', $today)
            ->first();

        if ($existing) {
            (new QueryBuilder($this->connection))
                ->table('blog_post_daily_stats')
                ->where('id', (int)$existing['id'])
                ->update([
                    'views_count' => new Expression('views_count + 1'),
                    'unique_ips' => new Expression('unique_ips + 1'),
                    'updated_at' => $now,
                ]);
        } else {
            (new QueryBuilder($this->connection))
                ->table('blog_post_daily_stats')
                ->insert([
                    'tenant_id' => $tenantId,
                    'post_id' => $postId,
                    'stat_date' => $today,
                    'views_count' => 1,
                    'unique_ips' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
        }

        (new QueryBuilder($this->connection))
            ->table('blog_posts')
            ->where('id', $postId)
            ->increment('view_count', 1);

        return true;
    }

    public function getPopularPostIds(string $tenantId, int $days = 30, int $limit = 5): array
    {
        $ts = strtotime("-{$days} days");
        $sinceDate = date('Y-m-d', $ts !== false ? $ts : time() - ($days * 86400));

        $rows = (new QueryBuilder($this->connection))
            ->table('blog_posts', 'p')
            ->leftJoin('blog_post_daily_stats', function (JoinClause $j) use ($sinceDate): void {
                $j->on('s.post_id', '=', 'p.id')
                    ->where('s.stat_date', '>=', $sinceDate);
            }, 's')
            ->select('p.id', new Expression('COALESCE(SUM(s.views_count), p.view_count) AS total_period_views'))
            ->where('p.tenant_id', $tenantId)
            ->where('p.status', 'published')
            ->whereNull('p.deleted_at')
            ->groupBy('p.id')
            ->orderBy('total_period_views', 'DESC')
            ->orderBy('p.published_at', 'DESC')
            ->limit($limit)
            ->pluck('id');

        return array_map('intval', $rows);
    }

    public function getDailyStats(string $tenantId, int $postId, int $days = 30): array
    {
        $ts = strtotime("-{$days} days");
        $sinceDate = date('Y-m-d', $ts !== false ? $ts : time() - ($days * 86400));

        return (new QueryBuilder($this->connection))
            ->table('blog_post_daily_stats')
            ->select('stat_date', 'views_count', 'unique_ips')
            ->where('tenant_id', $tenantId)
            ->where('post_id', $postId)
            ->where('stat_date', '>=', $sinceDate)
            ->orderBy('stat_date', 'ASC')
            ->get();
    }

    public function getTotalViews(string $tenantId): int
    {
        return (int)(new QueryBuilder($this->connection))
            ->table('blog_posts')
            ->where('tenant_id', $tenantId)
            ->whereNull('deleted_at')
            ->sum('view_count');
    }
}
