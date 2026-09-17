<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Search\DatabaseSearchService;
use App\Modules\Discovery\Application\Port\SearchQueryPortInterface;
use App\Services\PostPageResolver;
use PDO;
use Throwable;

final class DatabaseSearchQueryPort implements SearchQueryPortInterface
{
    private PDO|MemoryPdo $pdo;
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
        if ($pdo !== null) {
            $this->pdo = $pdo;
        } elseif ($connection !== null) {
            $this->pdo = $connection->getPdo();
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->pdo = app(Connection::class)->getPdo();
        } else {
            $this->pdo = (new Connection())->getPdo();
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
            $this->pdo,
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
        return $this->snippetHelper->calculateBatchPostSequenceNumbers($this->pdo, $threadId, $postIds);
    }

    public function calculatePostSequenceNumber(int $threadId, int $postId): int
    {
        return $this->snippetHelper->calculatePostSequenceNumber($this->pdo, $threadId, $postId);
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
        $threadSql = "SELECT t.id, t.title, t.slug, t.user_id, t.is_private,
                             c.name AS category_name
                      FROM threads t
                      JOIN categories c ON c.id = t.category_id
                      WHERE t.id = :threadId
                        AND t.deleted_at IS NULL
                        AND c.deleted_at IS NULL
                        AND c.is_active = 1
                        AND (t.tenant_id = :tenantId OR t.tenant_id IS NULL)
                        AND (COALESCE(t.is_private, 0) = 0 OR t.user_id = :userId)
                      LIMIT 1";

        $threadStmt = $this->pdo->prepare($threadSql);
        $threadStmt->bindValue(':threadId', $threadId, PDO::PARAM_INT);
        $threadStmt->bindValue(':tenantId', $tenantId, PDO::PARAM_INT);
        $threadStmt->bindValue(':userId', $currentUserId, PDO::PARAM_INT);
        $threadStmt->execute();
        $row = $threadStmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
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
        $countSql = "SELECT COUNT(*) FROM posts p WHERE p.thread_id = :threadId AND p.deleted_at IS NULL AND p.content LIKE :q";
        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->bindValue(':threadId', $threadId, PDO::PARAM_INT);
        $countStmt->bindValue(':q', $likeQuery, PDO::PARAM_STR);
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        if ($total === 0) {
            return $this->emptyThreadResult($page, $perPage);
        }

        $totalPages = max(1, (int)ceil($total / $perPage));
        $sql = "SELECT p.id, p.thread_id, p.content, p.created_at, p.user_id, u.username AS author_name
                FROM posts p
                LEFT JOIN users u ON u.id = p.user_id
                WHERE p.thread_id = :threadId AND p.deleted_at IS NULL AND p.content LIKE :q
                ORDER BY p.id ASC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':threadId', $threadId, PDO::PARAM_INT);
        $stmt->bindValue(':q', $likeQuery, PDO::PARAM_STR);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $results = $this->mapThreadPostsToResults($threadId, (string)$threadRow['title'], (string)$threadRow['category_name'], $rows, $cleanQuery, $threadPostsPerPage);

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
        $postIds = array_map(static fn(array $r): int => (int)$r['id'], $rows);
        $seqNumbers = $this->snippetHelper->calculateBatchPostSequenceNumbers($this->pdo, $threadId, $postIds);
        $results = [];

        foreach ($rows as $row) {
            $pId = (int)$row['id'];
            $snippet = $this->snippetHelper->buildSnippet((string)$row['content'], $cleanQuery);
            $postNumber = $seqNumbers[$pId] ?? $this->snippetHelper->calculatePostSequenceNumber($this->pdo, $threadId, $pId);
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
