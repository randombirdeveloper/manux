<?php

declare(strict_types=1);

namespace App\Database\Search;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use PDO;

final class DatabaseSearchService
{
    private PDO|MemoryPdo|Connection $pdo;
    private DatabaseThreadSearcher $threadSearcher;
    private DatabaseSearchPostHelper $postHelper;

    public function __construct(
        ?Connection $connection = null,
        PDO|MemoryPdo|null $pdo = null,
        ?DatabaseThreadSearcher $threadSearcher = null,
        ?DatabaseSearchPostHelper $postHelper = null
    ) {
        if ($pdo !== null) {
            $this->pdo = $pdo;
        } elseif ($connection !== null) {
            $this->pdo = $connection;
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->pdo = app(Connection::class);
        } else {
            $this->pdo = new Connection();
        }

        $this->threadSearcher = $threadSearcher ?? new DatabaseThreadSearcher();
        $this->postHelper = $postHelper ?? new DatabaseSearchPostHelper();
    }

    public function searchForum(
        int $tenantId,
        int $userId,
        string $likeQuery,
        int $limit,
        int $offset,
        ?int $categoryId = null,
        string $sort = 'relevance',
        string $cleanQuery = '',
        ?string $author = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?bool $hasSolution = null,
        ?bool $unanswered = null,
        ?bool $hasAttachments = null
    ): array {
        $baseQuery = (new QueryBuilder($this->pdo))
            ->table('threads', 't')
            ->join('categories', 'c.id', '=', 't.category_id', 'c')
            ->leftJoin('users', 'u.id', '=', 't.user_id', 'u')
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
            });

        if ($categoryId !== null && $categoryId > 0) {
            $baseQuery->where('t.category_id', $categoryId);
        }
        if ($author !== null && $author !== '') {
            $baseQuery->where('u.username', 'LIKE', '%' . $author . '%');
        }
        if ($dateFrom !== null && $dateFrom !== '') {
            $baseQuery->where('t.created_at', '>=', $dateFrom . ' 00:00:00');
        }
        if ($dateTo !== null && $dateTo !== '') {
            $baseQuery->where('t.created_at', '<=', $dateTo . ' 23:59:59');
        }
        if ($hasSolution === true) {
            $baseQuery->whereExists(function (QueryBuilder $q): void {
                $q->table('posts', 'p_sol')
                  ->select('id')
                  ->whereColumn('p_sol.thread_id', 't.id')
                  ->where('p_sol.is_solution', 1)
                  ->whereNull('p_sol.deleted_at');
            });
        }
        if ($unanswered === true) {
            $baseQuery->whereNotExists(function (QueryBuilder $q): void {
                $q->table('posts', 'p_ans')
                  ->select('id')
                  ->whereColumn('p_ans.thread_id', 't.id')
                  ->whereNull('p_ans.deleted_at');
            });
        }
        if ($hasAttachments === true) {
            $baseQuery->whereExists(function (QueryBuilder $q): void {
                $q->table('attachments', 'att')
                  ->select('id')
                  ->whereColumn('att.thread_id', 't.id');
            });
        }

        $baseQuery->where(function (QueryBuilder $q) use ($likeQuery): void {
            $q->where('t.title', 'LIKE', $likeQuery)
              ->orWhere('t.content', 'LIKE', $likeQuery)
              ->orWhere(function (QueryBuilder $sub) use ($likeQuery): void {
                  $sub->whereExists(function (QueryBuilder $postQuery) use ($likeQuery): void {
                      $postQuery->table('posts', 'p')
                                ->select('id')
                                ->whereColumn('p.thread_id', 't.id')
                                ->whereNull('p.deleted_at')
                                ->where('p.content', 'LIKE', $likeQuery);
                  });
              });
        });

        $countQuery = clone $baseQuery;
        $total = $countQuery->countDistinct('t.id');

        if ($total === 0) {
            return ['total' => 0, 'rows' => []];
        }

        $exactQuery = $cleanQuery !== '' ? $cleanQuery : trim($likeQuery, '%');
        $phraseQuery = '%' . $exactQuery . '%';

        $dataQuery = clone $baseQuery;
        $dataQuery->select(
            't.id',
            't.title',
            't.slug',
            't.user_id',
            't.content',
            't.created_at',
            't.views',
            'u.username AS author_name',
            'c.name AS category_name',
            'c.slug AS category_slug'
        );

        if ($sort === 'newest') {
            $dataQuery->orderBy('t.created_at', 'DESC')->orderBy('t.id', 'DESC');
        } elseif ($sort === 'oldest') {
            $dataQuery->orderBy('t.created_at', 'ASC')->orderBy('t.id', 'ASC');
        } else {
            $dataQuery->orderByRaw(
                "(CASE
                    WHEN LOWER(t.title) = :ord_exact THEN 1
                    WHEN t.title LIKE :ord_phrase THEN 2
                    WHEN t.title LIKE :ord_title_like THEN 3
                    WHEN t.content LIKE :ord_content_like THEN 4
                    ELSE 5
                END) ASC, t.created_at DESC, t.id DESC",
                [
                    'ord_exact' => strtolower($exactQuery),
                    'ord_phrase' => $phraseQuery,
                    'ord_title_like' => $likeQuery,
                    'ord_content_like' => $likeQuery,
                ]
            );
        }

        $rows = $dataQuery->limit($limit)->offset($offset)->get();

        return [
            'total' => $total,
            'rows' => is_array($rows) ? $rows : [],
        ];
    }

    public function searchThread(
        int $threadId,
        int $tenantId,
        int $userId,
        string $likeQuery,
        int $limit,
        int $offset,
        string $sort = 'oldest',
        string $cleanQuery = ''
    ): array {
        return $this->threadSearcher->search(
            $this->pdo,
            $threadId,
            $tenantId,
            $userId,
            $likeQuery,
            $limit,
            $offset,
            $sort,
            $cleanQuery
        );
    }

    public function fetchBatchMatchingPosts(array $threadIds, string $likeQuery): array
    {
        return $this->postHelper->fetchBatchMatchingPosts($this->pdo, $threadIds, $likeQuery);
    }

    public function getActiveCategories(int $tenantId): array
    {
        return $this->postHelper->getActiveCategories($this->pdo, $tenantId);
    }

    public function calculateBatchPostSequenceNumbers(int $threadId, array $postIds): array
    {
        return $this->postHelper->calculateBatchPostSequenceNumbers($this->pdo, $threadId, $postIds);
    }

    public function calculatePostSequenceNumber(int $threadId, int $postId): int
    {
        return $this->postHelper->calculatePostSequenceNumber($this->pdo, $threadId, $postId);
    }

    public function fetchMatchingPost(int $threadId, string $likeQuery): ?array
    {
        return $this->postHelper->fetchMatchingPost($this->pdo, $threadId, $likeQuery);
    }
}
