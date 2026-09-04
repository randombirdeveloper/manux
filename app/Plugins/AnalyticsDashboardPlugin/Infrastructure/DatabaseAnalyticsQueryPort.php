<?php

declare(strict_types=1);

namespace App\Plugins\AnalyticsDashboardPlugin\Infrastructure;

use App\Database\Connection;
use App\Plugins\AnalyticsDashboardPlugin\Contracts\AnalyticsQueryPortInterface;
use PDO;
use Throwable;

final class DatabaseAnalyticsQueryPort implements AnalyticsQueryPortInterface
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function snapshot(int $days = 30): array
    {
        $days = max(7, min($days, 90));
        $since = date('Y-m-d H:i:s', strtotime('-' . ($days - 1) . ' days'));
        $timeline = [];
        for ($offset = $days - 1; $offset >= 0; $offset--) {
            $date = date('Y-m-d', strtotime('-' . $offset . ' days'));
            $timeline[$date] = ['date' => $date, 'users' => 0, 'threads' => 0, 'posts' => 0];
        }
        foreach (['users' => 'users', 'threads' => 'threads', 'posts' => 'posts'] as $metric => $table) {
            foreach ($this->dates($table, $since) as $createdAt) {
                $date = substr($createdAt, 0, 10);
                if (isset($timeline[$date])) {
                    $timeline[$date][$metric]++;
                }
            }
        }
        return [
            'traffic' => [
                'dau' => $this->activeUsers(date('Y-m-d H:i:s', strtotime('-1 day'))),
                'mau' => $this->activeUsers(date('Y-m-d H:i:s', strtotime('-30 days'))),
                'timeline' => array_values($timeline),
            ],
            'moderation' => $this->moderation(),
            'search_opportunities' => $this->searchOpportunities(),
            'categories' => $this->categoryActivity(),
            'conversion_rate' => $this->conversionRate(),
        ];
    }

    private function dates(string $table, string $since): array
    {
        try {
            $statement = $this->connection->getPdo()->prepare("SELECT created_at FROM {$table} WHERE created_at >= :since");
            $statement?->execute(['since' => $since]);
            return array_map('strval', $statement?->fetchAll(PDO::FETCH_COLUMN) ?: []);
        } catch (Throwable) {
            return [];
        }
    }

    private function activeUsers(string $since): int
    {
        try {
            $statement = $this->connection->getPdo()->prepare('SELECT COUNT(DISTINCT user_id) FROM audit_logs WHERE user_id IS NOT NULL AND created_at >= :since');
            $statement?->execute(['since' => $since]);
            return (int)($statement?->fetchColumn() ?: 0);
        } catch (Throwable) {
            return 0;
        }
    }

    private function moderation(): array
    {
        try {
            $rows = $this->connection->getPdo()->query('SELECT status, COUNT(*) AS total FROM reports GROUP BY status');
            $counts = [];
            foreach ($rows?->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
                $counts[(string)$row['status']] = (int)$row['total'];
            }
            return ['pending' => $counts['pending'] ?? 0, 'resolved' => $counts['resolved'] ?? 0, 'dismissed' => $counts['dismissed'] ?? 0];
        } catch (Throwable) {
            return ['pending' => 0, 'resolved' => 0, 'dismissed' => 0];
        }
    }

    private function searchOpportunities(): array
    {
        try {
            $rows = $this->connection->getPdo()->query('SELECT query, COUNT(*) AS searches FROM search_query_logs WHERE result_count = 0 GROUP BY query ORDER BY searches DESC LIMIT 10');
            return $rows?->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable) {
            return [];
        }
    }

    private function categoryActivity(): array
    {
        try {
            $rows = $this->connection->getPdo()->query('SELECT c.id, c.name, COUNT(DISTINCT t.id) AS threads, COUNT(p.id) AS posts FROM categories c LEFT JOIN threads t ON t.category_id = c.id AND t.deleted_at IS NULL LEFT JOIN posts p ON p.thread_id = t.id AND p.deleted_at IS NULL GROUP BY c.id, c.name ORDER BY posts DESC, threads DESC LIMIT 12');
            return $rows?->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable) {
            return [];
        }
    }

    private function conversionRate(): float
    {
        try {
            $total = (int)($this->connection->getPdo()->query('SELECT COUNT(*) FROM users WHERE deleted_at IS NULL')?->fetchColumn() ?: 0);
            if ($total === 0) {
                return 0.0;
            }
            $active = (int)($this->connection->getPdo()->query('SELECT COUNT(DISTINCT user_id) FROM (SELECT user_id FROM threads WHERE deleted_at IS NULL UNION SELECT user_id FROM posts WHERE deleted_at IS NULL) activity')?->fetchColumn() ?: 0);
            return round(($active / $total) * 100, 2);
        } catch (Throwable) {
            return 0.0;
        }
    }
}
