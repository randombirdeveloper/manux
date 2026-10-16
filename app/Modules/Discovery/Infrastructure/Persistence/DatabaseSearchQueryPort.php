<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Database\Search\DatabaseSearchService;
use App\Modules\Discovery\Application\Port\SearchQueryPortInterface;
use App\Services\PostPageResolver;
use PDO;
use Throwable;

final class DatabaseSearchQueryPort implements SearchQueryPortInterface
{
    private Connection|PDO|MemoryPdo $connection;
    private ?DatabaseSearchService $searchService;
    private SearchSnippetHelper $snippetHelper;
    private ForumSearchQueryExecutor $forumExecutor;

    public function __construct(
        ?Connection $connection = null,
        PDO|MemoryPdo|null $pdo = null,
        ?DatabaseSearchService $searchService = null,
        ?SearchSnippetHelper $snippetHelper = null,
        ?ForumSearchQueryExecutor $forumExecutor = null
    ) {
        if ($connection !== null) {
            $this->connection = $connection;
        } elseif ($pdo !== null) {
            $this->connection = $pdo;
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->connection = app(Connection::class);
        } else {
            $this->connection = new Connection();
        }

        $this->searchService = $searchService;
        $this->snippetHelper = $snippetHelper ?? new SearchSnippetHelper();
        $this->forumExecutor = $forumExecutor ?? new ForumSearchQueryExecutor();
    }

    public function searchForum(
        string $query,
        int $tenantId,
        ?int $userId,
        int $page = 1,
        int $perPage = 20,
        int $threadPostsPerPage = 20,
        ?int $categoryId = null,
        ?string $author = null,
        ?string $dateFrom = null,
        ?string $dateTo = null,
        ?bool $hasSolution = null,
        ?bool $unanswered = null,
        ?bool $hasAttachments = null,
        string $sort = 'relevance'
    ): array {
        return $this->forumExecutor->search(
            $this->connection,
            $this->snippetHelper,
            $query,
            $tenantId,
            $userId,
            $page,
            $perPage,
            $threadPostsPerPage,
            $categoryId,
            $author,
            $dateFrom,
            $dateTo,
            $hasSolution,
            $unanswered,
            $hasAttachments,
            $sort
        );
    }

    public function searchThread(
        int $threadId,
        string $query,
        int $tenantId,
        ?int $userId,
        int $page = 1,
        int $perPage = 20,
        int $threadPostsPerPage = 20
    ): array {
        $cleanQuery = trim($query);
        if ($cleanQuery === '' || $threadId <= 0) {
            return $this->emptyThreadResult($page, $perPage);
        }

        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $offset = ($page - 1) * $perPage;
        $likeQuery = '%' . $cleanQuery . '%';
        $currentUserId = $userId ?? 0;

        try {
            $threadRow = $this->fetchAccessibleThread($threadId, $tenantId, $currentUserId);
            if (!$threadRow) {
                return [
                    'results' => [],
                    'total' => 0,
                    'error' => 'thread_not_accessible',
                    'page' => $page,
                    'per_page' => $perPage,
                    'total_pages' => 0,
                ];
            }

            return $this->executeThreadSearch(
                $threadId,
                $threadRow,
                $cleanQuery,
                $likeQuery,
                $page,
                $perPage,
                $offset,
                $threadPostsPerPage
            );
        } catch (Throwable $e) {
            error_log('[DatabaseSearchQueryPort] searchThread failed: ' . $e->getMessage());
            return [
                'results' => [],
                'total' => 0,
                'error' => 'search_failed',
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => 0,
            ];
        }
    }

    public function calculateBatchPostSequenceNumbers(int $threadId, array $postIds): array
    {
        return $this->snippetHelper->calculateBatchPostSequenceNumbers($this->connection, $threadId, $postIds);
    }

    public function calculatePostSequenceNumber(int $threadId, int $postId): int
    {
        return $this->snippetHelper->calculatePostSequenceNumber($this->connection, $threadId, $postId);
    }

    public function buildSnippet(string $content, string $query, int $length = 180): string
    {
        return $this->snippetHelper->buildSnippet($content, $query, $length);
    }

    private function emptyThreadResult(int $page, int $perPage): array
    {
        return [
            'results' => [],
            'total' => 0,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => 0,
        ];
    }

    private function fetchAccessibleThread(int $threadId, int $tenantId, int $currentUserId): ?array
    {
        $builder = new QueryBuilder($this->connection);
        return $builder->table('threads', 't')
            ->select('t.id', 't.title', 't.slug', 't.user_id', 't.is_private', 'c.name AS category_name')
            ->join('categories', 'c.id', '=', 't.category_id', 'c')
            ->where('t.id', $threadId)
            ->whereNull('t.deleted_at')
            ->where('c.is_active', 1)
            ->where(function (QueryBuilder $q) use ($tenantId) {
                $q->where('t.tenant_id', $tenantId)->orWhereNull('t.tenant_id');
            })
            ->where(function (QueryBuilder $q) use ($currentUserId) {
                $q->where('t.is_private', 0)->orWhereNull('t.is_private')->orWhere('t.user_id', $currentUserId);
            })
            ->first();
    }

    private function executeThreadSearch(
        int $threadId,
        array $threadRow,
        string $cleanQuery,
        string $likeQuery,
        int $page,
        int $perPage,
        int $offset,
        int $threadPostsPerPage
    ): array {
        $builder = new QueryBuilder($this->connection);
        $total = $builder->table('posts', 'p')
            ->where('p.thread_id', $threadId)
            ->whereNull('p.deleted_at')
            ->whereLike('p.content', $likeQuery)
            ->count();

        if ($total === 0) {
            return $this->emptyThreadResult($page, $perPage);
        }

        $totalPages = max(1, (int)ceil($total / $perPage));
        $query = new QueryBuilder($this->connection);
        $rows = $query->table('posts', 'p')
            ->select('p.id', 'p.thread_id', 'p.content', 'p.created_at', 'p.user_id', 'u.username AS author_name')
            ->leftJoin('users', 'u.id', '=', 'p.user_id', 'u')
            ->where('p.thread_id', $threadId)
            ->whereNull('p.deleted_at')
            ->whereLike('p.content', $likeQuery)
            ->orderBy('p.id', 'asc')
            ->offset($offset)
            ->limit($perPage)
            ->get();

        $results = $this->mapThreadPostsToResults($threadId, localized_value((string)$threadRow['title']), localized_value((string)$threadRow['category_name']), $rows, $cleanQuery, $threadPostsPerPage);

        return [
            'results' => $results,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
        ];
    }

    private function mapThreadPostsToResults(
        int $threadId,
        string $threadTitle,
        string $categoryName,
        array $rows,
        string $cleanQuery,
        int $threadPostsPerPage
    ): array {
        $anonFallback = (string)__('threads.anonymous_author');
        $postIds = array_map(static fn (array $r): int => (int)$r['id'], $rows);
        $seqNumbers = $this->snippetHelper->calculateBatchPostSequenceNumbers($this->connection, $threadId, $postIds);
        $results = [];

        foreach ($rows as $row) {
            $pId = (int)$row['id'];
            $snippet = $this->snippetHelper->buildSnippet((string)$row['content'], $cleanQuery);
            $postNumber = $seqNumbers[$pId] ?? $this->snippetHelper->calculatePostSequenceNumber($this->connection, $threadId, $pId);
            $postPage = PostPageResolver::calculatePageFromSequence($postNumber, $threadPostsPerPage);

            $baseUrl = function_exists('route') ? route('threads.show', ['id' => $threadId]) : "/threads/{$threadId}";
            $targetUrl = "{$baseUrl}?page={$postPage}#post-{$pId}";

            $results[] = [
                'type' => 'post',
                'thread_id' => $threadId,
                'post_id' => $pId,
                'title' => $threadTitle,
                'snippet' => $snippet,
                'author_name' => !empty($row['author_name']) ? (string)$row['author_name'] : $anonFallback,
                'created_at' => (string)$row['created_at'],
                'target_url' => $targetUrl,
                'category_name' => $categoryName,
                'post_number' => $postNumber,
            ];
        }

        return $results;
    }
}
