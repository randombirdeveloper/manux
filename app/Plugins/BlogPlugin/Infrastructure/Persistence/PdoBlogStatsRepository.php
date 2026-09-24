<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogStatsRepositoryInterface;
use PDO;

class PdoBlogStatsRepository implements BlogStatsRepositoryInterface
{
    private PDO|MemoryPdo $pdo;

    public function __construct(?Connection $connection = null, PDO|MemoryPdo|null $pdo = null)
    {
        if ($pdo !== null) {
            $this->pdo = $pdo;
        } elseif ($connection !== null) {
            $this->pdo = $connection->getPdo();
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->pdo = app(Connection::class)->getPdo();
        } else {
            $this->pdo = (new Connection())->getPdo();
        }
    }

    public function recordView(string $tenantId, int $postId, string $ipAddress): bool
    {
        $today = date('Y-m-d');
        $now = date('Y-m-d H:i:s');

        $stmt = $this->pdo->prepare('SELECT id, views_count, unique_ips FROM blog_post_daily_stats
            WHERE tenant_id = :tenant_id AND post_id = :post_id AND stat_date = :stat_date LIMIT 1');
        $stmt->execute([
            'tenant_id' => $tenantId,
            'post_id' => $postId,
            'stat_date' => $today,
        ]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existing) {
            $upd = $this->pdo->prepare('UPDATE blog_post_daily_stats
                SET views_count = views_count + 1, unique_ips = unique_ips + 1, updated_at = :updated_at
                WHERE id = :id');
            $upd->execute([
                'updated_at' => $now,
                'id' => $existing['id'],
            ]);
        } else {
            $ins = $this->pdo->prepare('INSERT INTO blog_post_daily_stats (
                tenant_id, post_id, stat_date, views_count, unique_ips, created_at, updated_at
            ) VALUES (
                :tenant_id, :post_id, :stat_date, 1, 1, :created_at, :updated_at
            )');
            $ins->execute([
                'tenant_id' => $tenantId,
                'post_id' => $postId,
                'stat_date' => $today,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $updPost = $this->pdo->prepare('UPDATE blog_posts SET view_count = view_count + 1 WHERE id = :id');
        $updPost->execute(['id' => $postId]);

        return true;
    }

    public function getPopularPostIds(string $tenantId, int $days = 30, int $limit = 5): array
    {
        $ts = strtotime("-{$days} days");
        $sinceDate = date('Y-m-d', $ts !== false ? $ts : time() - ($days * 86400));

        $sql = "SELECT p.id, COALESCE(SUM(s.views_count), p.view_count) as total_period_views
                FROM blog_posts p
                LEFT JOIN blog_post_daily_stats s ON s.post_id = p.id AND s.stat_date >= :since_date
                WHERE p.tenant_id = :tenant_id AND p.status = 'published' AND p.deleted_at IS NULL
                GROUP BY p.id
                ORDER BY total_period_views DESC, p.published_at DESC
                LIMIT {$limit}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'since_date' => $sinceDate,
            'tenant_id' => $tenantId,
        ]);

        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function getDailyStats(string $tenantId, int $postId, int $days = 30): array
    {
        $ts = strtotime("-{$days} days");
        $sinceDate = date('Y-m-d', $ts !== false ? $ts : time() - ($days * 86400));

        $stmt = $this->pdo->prepare('SELECT stat_date, views_count, unique_ips
            FROM blog_post_daily_stats
            WHERE tenant_id = :tenant_id AND post_id = :post_id AND stat_date >= :since_date
            ORDER BY stat_date ASC');
        $stmt->execute([
            'tenant_id' => $tenantId,
            'post_id' => $postId,
            'since_date' => $sinceDate,
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTotalViews(string $tenantId): int
    {
        $stmt = $this->pdo->prepare('SELECT SUM(view_count) FROM blog_posts WHERE tenant_id = :tenant_id AND deleted_at IS NULL');
        $stmt->execute(['tenant_id' => $tenantId]);
        return (int)$stmt->fetchColumn();
    }
}
