<?php

declare(strict_types=1);

namespace App\Plugins\AnalyticsDashboardPlugin\Infrastructure;

use App\Database\Connection;
use App\Database\Query\Expression;
use App\Database\Query\QueryBuilder;
use App\Plugins\AnalyticsDashboardPlugin\Contracts\AnalyticsQueryPortInterface;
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
            $rows = (new QueryBuilder($this->connection))
                ->table($table)
                ->select('created_at')
                ->where('created_at', '>=', $since)
                ->get();

            return array_map(fn ($r) => (string)($r['created_at'] ?? ''), is_array($rows) ? $rows : []);
        } catch (Throwable) {
            return [];
        }
    }

    private function activeUsers(string $since): int
    {
        try {
            $val = (new QueryBuilder($this->connection))
                ->table('audit_logs')
                ->select(new Expression('COUNT(DISTINCT user_id) as cnt'))
                ->whereNotNull('user_id')
                ->where('created_at', '>=', $since)
                ->first();

            return (int)($val['cnt'] ?? 0);
        } catch (Throwable) {
            return 0;
        }
    }

    private function moderation(): array
    {
        try {
            $rows = (new QueryBuilder($this->connection))
                ->table('reports')
                ->select('status', new Expression('COUNT(*) AS total'))
                ->groupBy('status')
                ->get();

            $counts = [];
            foreach (is_array($rows) ? $rows : [] as $row) {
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
            $rows = (new QueryBuilder($this->connection))
                ->table('search_query_logs')
                ->select('query', new Expression('COUNT(*) AS searches'))
                ->where('result_count', '=', 0)
                ->groupBy('query')
                ->orderBy('searches', 'desc')
                ->limit(10)
                ->get();

            return is_array($rows) ? $rows : [];
        } catch (Throwable) {
            return [];
        }
    }

    private function categoryActivity(): array
    {
        try {
            $rows = (new QueryBuilder($this->connection))
                ->table('categories', 'c')
                ->leftJoin('threads', function ($j) {
                    $j->on('t.category_id', '=', 'c.id')
                      ->whereNull('t.deleted_at');
                }, 't')
                ->leftJoin('posts', function ($j) {
                    $j->on('p.thread_id', '=', 't.id')
                      ->whereNull('p.deleted_at');
                }, 'p')
                ->select(
                    'c.id',
                    'c.name',
                    new Expression('COUNT(DISTINCT t.id) AS threads'),
                    new Expression('COUNT(p.id) AS posts')
                )
                ->groupBy('c.id', 'c.name')
                ->orderBy('posts', 'desc')
                ->orderBy('threads', 'desc')
                ->limit(12)
                ->get();

            $result = [];
            foreach (is_array($rows) ? $rows : [] as $row) {
                if (is_array($row)) {
                    $row['name'] = function_exists('localized_value') ? localized_value($row['name'] ?? '') : (string)($row['name'] ?? '');
                    $result[] = $row;
                }
            }

            return $result;
        } catch (Throwable) {
            return [];
        }
    }

    private function conversionRate(): float
    {
        try {
            $total = (new QueryBuilder($this->connection))
                ->table('users')
                ->whereNull('deleted_at')
                ->count();

            if ($total === 0) {
                return 0.0;
            }

            $tSub = (new QueryBuilder($this->connection))
                ->table('threads')
                ->select('user_id')
                ->whereNull('deleted_at');
            $pSub = (new QueryBuilder($this->connection))
                ->table('posts')
                ->select('user_id')
                ->whereNull('deleted_at');

            $unionSql = "({$tSub->toSql()} UNION {$pSub->toSql()})";
            $row = (new QueryBuilder($this->connection))
                ->table($unionSql, 'activity')
                ->select(new Expression('COUNT(DISTINCT user_id) as cnt'))
                ->first();

            $active = (int)($row['cnt'] ?? 0);

            return round(($active / $total) * 100, 2);
        } catch (Throwable) {
            return 0.0;
        }
    }
}
