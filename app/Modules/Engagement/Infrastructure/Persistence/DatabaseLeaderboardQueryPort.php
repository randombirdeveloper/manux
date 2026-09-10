<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Infrastructure\Persistence;

use App\Database\Connection;
use App\Modules\Engagement\Application\Port\LeaderboardQueryPortInterface;
use PDO;

class DatabaseLeaderboardQueryPort implements LeaderboardQueryPortInterface
{
    private \App\Gamification\ReputationEngine $reputationEngine;

    public function __construct(private Connection $connection)
    {
        $this->reputationEngine = new \App\Gamification\ReputationEngine();
    }

    public function getLeaderboard(string $period = 'all_time', int $limit = 50, string $sort = 'reputation'): array
    {
        $pdo = $this->connection->getPdo();
        $safeLimit = max(1, min($limit, 100));
        $safeSort = in_array($sort, ['reputation', 'posts', 'threads'], true) ? $sort : 'reputation';

        if ($period !== 'all_time' && $this->hasTable($pdo, 'threads') && $this->hasTable($pdo, 'posts')) {
            return $this->getPeriodLeaderboard($pdo, $period, $safeLimit, $safeSort);
        }

        return $this->getAllTimeLeaderboard($pdo, $safeLimit, $safeSort);
    }

    private function getAllTimeLeaderboard(PDO|\App\Database\MemoryPdo $pdo, int $limit, string $sort = 'reputation'): array
    {
        $hasThreads = $this->hasTable($pdo, 'threads');
        $hasPosts = $this->hasTable($pdo, 'posts');

        $orderBy = match ($sort) {
            'posts' => 'posts_count DESC, u.reputation DESC, u.id ASC',
            'threads' => 'threads_count DESC, u.reputation DESC, u.id ASC',
            default => 'u.reputation DESC, u.id ASC',
        };

        if ($hasThreads && $hasPosts) {
            $sql = "SELECT u.id, u.username, u.reputation, COALESCE(u.leaderboard_opt_out, 0) as leaderboard_opt_out,
                           COALESCE(t.threads_count, 0) as threads_count,
                           COALESCE(p.posts_count, 0) as posts_count
                    FROM users u
                    LEFT JOIN (
                        SELECT user_id, COUNT(*) as threads_count
                        FROM threads
                        WHERE deleted_at IS NULL
                        GROUP BY user_id
                    ) t ON t.user_id = u.id
                    LEFT JOIN (
                        SELECT user_id, COUNT(*) as posts_count
                        FROM posts
                        WHERE deleted_at IS NULL
                        GROUP BY user_id
                    ) p ON p.user_id = u.id
                    ORDER BY {$orderBy}
                    LIMIT :limit";
        } else {
            $sql = "SELECT u.id, u.username, u.reputation, COALESCE(u.leaderboard_opt_out, 0) as leaderboard_opt_out,
                           0 as threads_count, 0 as posts_count
                    FROM users u
                    ORDER BY {$orderBy}
                    LIMIT :limit";
        }

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->formatLeaderboardRows($rows, 'all_time', $sort);
    }

    private function getPeriodLeaderboard(PDO|\App\Database\MemoryPdo $pdo, string $period, int $limit, string $sort = 'reputation'): array
    {
        $intervalDays = $period === 'weekly' ? 7 : 30;
        $since = date('Y-m-d H:i:s', strtotime("-{$intervalDays} days"));

        $orderBy = match ($sort) {
            'posts' => 'posts_count DESC, period_reputation DESC, u.reputation DESC, u.id ASC',
            'threads' => 'threads_count DESC, period_reputation DESC, u.reputation DESC, u.id ASC',
            default => 'period_reputation DESC, u.reputation DESC, u.id ASC',
        };

        $sql = "SELECT u.id, u.username, u.reputation, COALESCE(u.leaderboard_opt_out, 0) as leaderboard_opt_out,
                       COALESCE(t.thread_cnt, 0) as threads_count,
                       COALESCE(p.post_cnt, 0) as posts_count,
                       (COALESCE(t.thread_pts, 0) + COALESCE(p.post_pts, 0) + COALESCE(p.solution_pts, 0)) as period_reputation
                FROM users u
                LEFT JOIN (
                    SELECT user_id, COUNT(*) * 5 as thread_pts, COUNT(*) as thread_cnt
                    FROM threads
                    WHERE created_at >= :since1 AND deleted_at IS NULL
                    GROUP BY user_id
                ) t ON t.user_id = u.id
                LEFT JOIN (
                    SELECT user_id,
                           COUNT(*) * 2 as post_pts,
                           COUNT(*) as post_cnt,
                           SUM(CASE WHEN is_solution = 1 THEN 15 ELSE 0 END) as solution_pts
                    FROM posts
                    WHERE created_at >= :since2 AND deleted_at IS NULL
                    GROUP BY user_id
                ) p ON p.user_id = u.id
                ORDER BY {$orderBy}
                LIMIT :limit";

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':since1', $since, PDO::PARAM_STR);
        $stmt->bindValue(':since2', $since, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $this->formatLeaderboardRows($rows, $period, $sort);
    }

    private function formatLeaderboardRows(array $rows, string $period, string $sort = 'reputation'): array
    {
        $results = [];
        $rank = 1;
        foreach ($rows as $row) {
            $optOut = (bool)($row['leaderboard_opt_out'] ?? false);
            $points = $period === 'all_time'
                ? (int)($row['reputation'] ?? 0)
                : (int)($row['period_reputation'] ?? $row['reputation'] ?? 0);

            $results[] = [
                'rank' => $rank++,
                'user_id' => $optOut ? 0 : (int)$row['id'],
                'username' => $optOut ? (string)__('gamification.leaderboard.anonymous_user') : (string)$row['username'],
                'reputation' => $points,
                'total_reputation' => (int)($row['reputation'] ?? 0),
                'threads_count' => (int)($row['threads_count'] ?? 0),
                'posts_count' => (int)($row['posts_count'] ?? 0),
                'rank_title' => $this->reputationEngine->calculateRank($points),
                'is_anonymous' => $optOut,
                'sort' => $sort,
            ];
        }

        return $results;
    }

    private function hasTable(PDO|\App\Database\MemoryPdo $pdo, string $tableName): bool
    {
        try {
            if ($pdo instanceof \App\Database\MemoryPdo) {
                return !empty($pdo->getRows($tableName));
            }
            $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
            if ($driver === 'sqlite') {
                $stmt = $pdo->prepare("SELECT 1 FROM sqlite_master WHERE type='table' AND name = :name");
            } else {
                $stmt = $pdo->prepare('SHOW TABLES LIKE :name');
            }
            $stmt->execute([':name' => $tableName]);
            return (bool)$stmt->fetchColumn();
        } catch (\Throwable) {
            return false;
        }
    }
}
