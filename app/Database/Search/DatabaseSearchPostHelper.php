<?php

declare(strict_types=1);

namespace App\Database\Search;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\JoinClause;
use App\Database\Query\QueryBuilder;
use PDO;
use Throwable;

final class DatabaseSearchPostHelper
{
    public function fetchBatchMatchingPosts(PDO|MemoryPdo|Connection $pdo, array $threadIds, string $likeQuery): array
    {
        $cleanIds = array_values(array_filter(array_map('intval', $threadIds), static fn (int $id): bool => $id > 0));
        if (empty($cleanIds)) {
            return [];
        }

        try {
            $rows = (new QueryBuilder($pdo))
                ->table('posts', 'p')
                ->select('p.id', 'p.thread_id', 'p.content')
                ->whereIn('p.thread_id', $cleanIds)
                ->whereNull('p.deleted_at')
                ->where('p.content', 'LIKE', $likeQuery)
                ->orderBy('p.thread_id', 'ASC')
                ->orderBy('p.id', 'ASC')
                ->get();

            $grouped = [];
            foreach ($rows as $row) {
                $tId = (int)$row['thread_id'];
                if (!isset($grouped[$tId])) {
                    $grouped[$tId] = [
                        'id' => (int)$row['id'],
                        'content' => (string)$row['content'],
                    ];
                }
            }

            return $grouped;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function fetchMatchingPost(PDO|MemoryPdo|Connection $pdo, int $threadId, string $likeQuery): ?array
    {
        try {
            $row = (new QueryBuilder($pdo))
                ->table('posts')
                ->select('id', 'content')
                ->where('thread_id', $threadId)
                ->whereNull('deleted_at')
                ->where('content', 'LIKE', $likeQuery)
                ->orderBy('id', 'ASC')
                ->first();

            if (!is_array($row) || empty($row['content'])) {
                return null;
            }

            return [
                'id' => (int)$row['id'],
                'content' => (string)$row['content'],
            ];
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    public function calculateBatchPostSequenceNumbers(PDO|MemoryPdo|Connection $pdo, int $threadId, array $postIds): array
    {
        $cleanIds = array_values(array_filter(array_map('intval', $postIds), static fn (int $id): bool => $id > 0));
        if (empty($cleanIds)) {
            return [];
        }

        try {
            $rows = (new QueryBuilder($pdo))
                ->table('posts', 'p')
                ->leftJoin('posts', function (JoinClause $j) {
                    $j->on('p2.thread_id', '=', 'p.thread_id')
                      ->on('p2.id', '<=', 'p.id')
                      ->whereNull('p2.deleted_at');
                }, alias: 'p2')
                ->select('p.id', QueryBuilder::raw('COUNT(p2.id) AS seq_num'))
                ->where('p.thread_id', $threadId)
                ->whereIn('p.id', $cleanIds)
                ->whereNull('p.deleted_at')
                ->groupBy('p.id')
                ->get();

            $results = [];
            foreach ($rows as $row) {
                $results[(int)$row['id']] = max(1, (int)$row['seq_num']);
            }

            return $results;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function calculatePostSequenceNumber(PDO|MemoryPdo|Connection $pdo, int $threadId, int $postId): int
    {
        try {
            $count = (new QueryBuilder($pdo))
                ->table('posts')
                ->where('thread_id', $threadId)
                ->where('id', '<=', $postId)
                ->whereNull('deleted_at')
                ->count();

            return max(1, $count);
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return 1;
        }
    }

    public function getActiveCategories(PDO|MemoryPdo|Connection $pdo, int $tenantId): array
    {
        try {
            return (new QueryBuilder($pdo))
                ->table('categories')
                ->select('id', 'name', 'slug')
                ->where('is_active', 1)
                ->whereNull('deleted_at')
                ->where(function (QueryBuilder $q) use ($tenantId) {
                    $q->where('tenant_id', $tenantId)
                      ->orWhereNull('tenant_id');
                })
                ->orderBy('name', 'ASC')
                ->get();
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return [];
        }
    }
}
