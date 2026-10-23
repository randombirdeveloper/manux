<?php

declare(strict_types=1);

namespace App\Database\Search;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use PDO;

final class DatabaseThreadSearcher
{
    public function search(
        PDO|MemoryPdo|Connection $pdo,
        int $threadId,
        int $tenantId,
        int $userId,
        string $likeQuery,
        int $limit,
        int $offset,
        string $sort = 'oldest',
        string $cleanQuery = ''
    ): array {
        $threadRow = (new QueryBuilder($pdo))
            ->table('threads', 't')
            ->join('categories', 'c.id', '=', 't.category_id', 'c')
            ->select('t.id', 't.title', 't.slug', 't.user_id', 't.is_private', 'c.name AS category_name')
            ->where('t.id', $threadId)
            ->whereNull('t.deleted_at')
            ->whereNull('c.deleted_at')
            ->where('c.is_active', 1)
            ->where(function (QueryBuilder $q) use ($tenantId) {
                $q->where('t.tenant_id', $tenantId)
                  ->orWhereNull('t.tenant_id');
            })
            ->where(function (QueryBuilder $q) use ($userId) {
                $q->whereRaw('COALESCE(t.is_private, 0) = 0')
                  ->orWhere('t.user_id', $userId);
            })
            ->first();

        if (!is_array($threadRow)) {
            return ['thread' => null, 'total' => 0, 'rows' => []];
        }

        $total = (new QueryBuilder($pdo))
            ->table('posts', 'p')
            ->where('p.thread_id', $threadId)
            ->whereNull('p.deleted_at')
            ->where('p.content', 'LIKE', $likeQuery)
            ->count();

        if ($total === 0) {
            return ['thread' => $threadRow, 'total' => 0, 'rows' => []];
        }

        $exactQuery = $cleanQuery !== '' ? $cleanQuery : trim($likeQuery, '%');
        $phraseQuery = '%' . $exactQuery . '%';
        $isRelevance = $sort === 'relevance';

        $qb = (new QueryBuilder($pdo))
            ->table('posts', 'p')
            ->leftJoin('users', 'u.id', '=', 'p.user_id', 'u')
            ->select('p.id', 'p.thread_id', 'p.content', 'p.created_at', 'p.user_id', 'u.username AS author_name')
            ->where('p.thread_id', $threadId)
            ->whereNull('p.deleted_at')
            ->where('p.content', 'LIKE', $likeQuery);

        if ($sort === 'newest') {
            $qb->orderBy('p.id', 'DESC');
        } elseif ($isRelevance) {
            $qb->orderByRaw(
                "(CASE
                    WHEN p.content LIKE :ord_phrase THEN 1
                    WHEN p.content LIKE :ord_like THEN 2
                    ELSE 3
                END) ASC, p.id ASC",
                [
                    'ord_phrase' => $phraseQuery,
                    'ord_like' => $likeQuery,
                ]
            );
        } else {
            $qb->orderBy('p.id', 'ASC');
        }

        $rows = $qb->limit($limit)->offset($offset)->get();

        return [
            'thread' => $threadRow,
            'total' => $total,
            'rows' => is_array($rows) ? $rows : [],
        ];
    }
}
