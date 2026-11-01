<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\Query\Expression;
use App\Database\Query\QueryBuilder;
use App\Database\TableGateway;
use App\Modules\Engagement\Application\Port\LeaderboardQueryPortInterface;

class DatabaseLeaderboardQueryPort implements LeaderboardQueryPortInterface
{
    private \App\Gamification\ReputationEngine $reputationEngine;
    private TableGateway $tableGateway;

    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? (function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : new Connection());
        $this->reputationEngine = new \App\Gamification\ReputationEngine();
        $this->tableGateway = new TableGateway($this->connection);
    }

    public function getLeaderboard(string $period = 'all_time', int $limit = 50, string $sort = 'reputation'): array
    {
        $safeLimit = max(1, min($limit, 100));
        $safeSort = in_array($sort, ['reputation', 'posts', 'threads'], true) ? $sort : 'reputation';

        if ($period !== 'all_time' && $this->tableGateway->hasTable('threads') && $this->tableGateway->hasTable('posts')) {
            return $this->getPeriodLeaderboard($period, $safeLimit, $safeSort);
        }

        return $this->getAllTimeLeaderboard($safeLimit, $safeSort);
    }

    private function getAllTimeLeaderboard(int $limit, string $sort = 'reputation'): array
    {
        $hasThreads = $this->tableGateway->hasTable('threads');
        $hasPosts = $this->tableGateway->hasTable('posts');

        $builder = (new QueryBuilder($this->connection))
            ->table('users', 'u');

        if ($hasThreads && $hasPosts) {
            $threadSub = (new QueryBuilder($this->connection))
                ->table('threads')
                ->select('user_id', new Expression('COUNT(*) as threads_count'))
                ->whereNull('deleted_at')
                ->groupBy('user_id');

            $postSub = (new QueryBuilder($this->connection))
                ->table('posts')
                ->select('user_id', new Expression('COUNT(*) as posts_count'))
                ->whereNull('deleted_at')
                ->groupBy('user_id');

            $builder->select(
                'u.*',
                new Expression('COALESCE(u.leaderboard_opt_out, 0) as leaderboard_opt_out'),
                new Expression('COALESCE(t.threads_count, 0) as threads_count'),
                new Expression('COALESCE(p.posts_count, 0) as posts_count')
            )
            ->leftJoinSub($threadSub, 't', 't.user_id', '=', 'u.id')
            ->leftJoinSub($postSub, 'p', 'p.user_id', '=', 'u.id');
        } else {
            $builder->select(
                'u.*',
                new Expression('COALESCE(u.leaderboard_opt_out, 0) as leaderboard_opt_out'),
                new Expression('0 as threads_count'),
                new Expression('0 as posts_count')
            );
        }

        if ($sort === 'posts') {
            $builder->orderBy('posts_count', 'desc')
                ->orderBy('u.reputation', 'desc')
                ->orderBy('u.id', 'asc');
        } elseif ($sort === 'threads') {
            $builder->orderBy('threads_count', 'desc')
                ->orderBy('u.reputation', 'desc')
                ->orderBy('u.id', 'asc');
        } else {
            $builder->orderBy('u.reputation', 'desc')
                ->orderBy('u.id', 'asc');
        }

        $rows = $builder->limit($limit)->get();

        return $this->formatLeaderboardRows(is_array($rows) ? $rows : [], 'all_time', $sort);
    }

    private function getPeriodLeaderboard(string $period, int $limit, string $sort = 'reputation'): array
    {
        $intervalDays = $period === 'weekly' ? 7 : 30;
        $since = date('Y-m-d H:i:s', strtotime("-{$intervalDays} days"));

        $threadSub = (new QueryBuilder($this->connection))
            ->table('threads')
            ->select(
                'user_id',
                new Expression('COUNT(*) * 5 as thread_pts'),
                new Expression('COUNT(*) as thread_cnt')
            )
            ->where('created_at', '>=', $since)
            ->whereNull('deleted_at')
            ->groupBy('user_id');

        $postSub = (new QueryBuilder($this->connection))
            ->table('posts')
            ->select(
                'user_id',
                new Expression('COUNT(*) * 2 as post_pts'),
                new Expression('COUNT(*) as post_cnt'),
                new Expression('SUM(CASE WHEN is_solution = 1 THEN 15 ELSE 0 END) as solution_pts')
            )
            ->where('created_at', '>=', $since)
            ->whereNull('deleted_at')
            ->groupBy('user_id');

        $builder = (new QueryBuilder($this->connection))
            ->table('users', 'u')
            ->select(
                'u.*',
                new Expression('COALESCE(u.leaderboard_opt_out, 0) as leaderboard_opt_out'),
                new Expression('COALESCE(t.thread_cnt, 0) as threads_count'),
                new Expression('COALESCE(p.post_cnt, 0) as posts_count'),
                new Expression('(COALESCE(t.thread_pts, 0) + COALESCE(p.post_pts, 0) + COALESCE(p.solution_pts, 0)) as period_reputation')
            )
            ->leftJoinSub($threadSub, 't', 't.user_id', '=', 'u.id')
            ->leftJoinSub($postSub, 'p', 'p.user_id', '=', 'u.id');

        if ($sort === 'posts') {
            $builder->orderBy('posts_count', 'desc')
                ->orderBy('period_reputation', 'desc')
                ->orderBy('u.reputation', 'desc')
                ->orderBy('u.id', 'asc');
        } elseif ($sort === 'threads') {
            $builder->orderBy('threads_count', 'desc')
                ->orderBy('period_reputation', 'desc')
                ->orderBy('u.reputation', 'desc')
                ->orderBy('u.id', 'asc');
        } else {
            $builder->orderBy('period_reputation', 'desc')
                ->orderBy('u.reputation', 'desc')
                ->orderBy('u.id', 'asc');
        }

        $rows = $builder->limit($limit)->get();

        return $this->formatLeaderboardRows(is_array($rows) ? $rows : [], $period, $sort);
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

            $rawRank = $this->reputationEngine->calculateRank($points);
            $rankKey = 'gamification.ranks.' . strtolower(str_replace(' ', '_', $rawRank));
            $translatedRank = (string)__($rankKey);
            $rankTitle = ($translatedRank !== '' && $translatedRank !== $rankKey) ? $translatedRank : $rawRank;
            $rawAvatar = $optOut ? '' : (string)($row['avatar_path'] ?? $row['avatar'] ?? '');
            $avatarPath = $rawAvatar !== '' ? \App\Core\UploadPathConfig::getAvatarUrl($rawAvatar) : '';

            $results[] = [
                'rank' => $rank++,
                'user_id' => $optOut ? 0 : (int)$row['id'],
                'username' => $optOut ? (string)__('gamification.leaderboard.anonymous_user') : (string)$row['username'],
                'avatar' => $avatarPath,
                'avatar_path' => $avatarPath,
                'reputation' => $points,
                'total_reputation' => (int)($row['reputation'] ?? 0),
                'threads_count' => (int)($row['threads_count'] ?? 0),
                'posts_count' => (int)($row['posts_count'] ?? 0),
                'rank_title' => $rankTitle,
                'is_anonymous' => $optOut,
                'sort' => $sort,
            ];
        }

        return $results;
    }
}
