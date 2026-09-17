<?php

declare(strict_types=1);

namespace App\Database\Search;

use App\Database\Connection;
use App\Database\MemoryPdo;
use PDO;

final class DatabaseSearchService
{
    private PDO|MemoryPdo $pdo;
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
            $this->pdo = $connection->getPdo();
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->pdo = app(Connection::class)->getPdo();
        } else {
            $this->pdo = (new Connection())->getPdo();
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
        $extraFilters = '';
        if ($categoryId !== null && $categoryId > 0) {
            $extraFilters .= ' AND t.category_id = :categoryId';
        }
        if ($author !== null && $author !== '') {
            $extraFilters .= ' AND u.username LIKE :author';
        }
        if ($dateFrom !== null && $dateFrom !== '') {
            $extraFilters .= ' AND t.created_at >= :dateFrom';
        }
        if ($dateTo !== null && $dateTo !== '') {
            $extraFilters .= ' AND t.created_at <= :dateTo';
        }
        if ($hasSolution === true) {
            $extraFilters .= ' AND EXISTS (SELECT 1 FROM posts p_sol WHERE p_sol.thread_id = t.id AND p_sol.is_solution = 1 AND p_sol.deleted_at IS NULL)';
        }
        if ($unanswered === true) {
            $extraFilters .= ' AND NOT EXISTS (SELECT 1 FROM posts p_ans WHERE p_ans.thread_id = t.id AND p_ans.deleted_at IS NULL)';
        }
        if ($hasAttachments === true) {
            $extraFilters .= ' AND EXISTS (SELECT 1 FROM attachments att WHERE att.thread_id = t.id)';
        }

        $countSql = "SELECT COUNT(DISTINCT t.id)
                     FROM threads t
                     JOIN categories c ON c.id = t.category_id
                     LEFT JOIN users u ON u.id = t.user_id
                     WHERE t.deleted_at IS NULL
                       AND c.deleted_at IS NULL
                       AND c.is_active = 1
                       AND (t.tenant_id = :tenantId OR t.tenant_id IS NULL)
                       AND (COALESCE(t.is_private, 0) = 0 OR t.user_id = :userId)
                       {$extraFilters}
                       AND (
                         t.title LIKE :q1
                         OR t.content LIKE :q2
                         OR EXISTS (
                           SELECT 1 FROM posts p
                           WHERE p.thread_id = t.id
                             AND p.deleted_at IS NULL
                             AND p.content LIKE :q3
                         )
                       )";

        $countStmt = $this->pdo->prepare($countSql);
        $countStmt->bindValue(':tenantId', $tenantId, PDO::PARAM_INT);
        $countStmt->bindValue(':userId', $userId, PDO::PARAM_INT);
        $countStmt->bindValue(':q1', $likeQuery, PDO::PARAM_STR);
        $countStmt->bindValue(':q2', $likeQuery, PDO::PARAM_STR);
        $countStmt->bindValue(':q3', $likeQuery, PDO::PARAM_STR);
        if ($categoryId !== null && $categoryId > 0) {
            $countStmt->bindValue(':categoryId', $categoryId, PDO::PARAM_INT);
        }
        if ($author !== null && $author !== '') {
            $countStmt->bindValue(':author', '%' . $author . '%', PDO::PARAM_STR);
        }
        if ($dateFrom !== null && $dateFrom !== '') {
            $countStmt->bindValue(':dateFrom', $dateFrom . ' 00:00:00', PDO::PARAM_STR);
        }
        if ($dateTo !== null && $dateTo !== '') {
            $countStmt->bindValue(':dateTo', $dateTo . ' 23:59:59', PDO::PARAM_STR);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        if ($total === 0) {
            return ['total' => 0, 'rows' => []];
        }

        $exactQuery = $cleanQuery !== '' ? $cleanQuery : trim($likeQuery, '%');
        $phraseQuery = '%' . $exactQuery . '%';

        $isRelevance = !in_array($sort, ['newest', 'oldest'], true);
        $orderClause = match ($sort) {
            'newest' => 'ORDER BY t.created_at DESC, t.id DESC',
            'oldest' => 'ORDER BY t.created_at ASC, t.id ASC',
            default => 'ORDER BY (CASE
                WHEN LOWER(t.title) = LOWER(:exactQ) THEN 1
                WHEN t.title LIKE :phraseQ THEN 2
                WHEN t.title LIKE :orderTitleQ THEN 3
                WHEN t.content LIKE :orderContentQ THEN 4
                ELSE 5
            END) ASC, t.created_at DESC, t.id DESC',
        };

        $sql = "SELECT t.id, t.title, t.slug, t.user_id, t.content, t.created_at, t.views,
                       u.username AS author_name,
                       c.name AS category_name, c.slug AS category_slug
                FROM threads t
                JOIN categories c ON c.id = t.category_id
                LEFT JOIN users u ON u.id = t.user_id
                WHERE t.deleted_at IS NULL
                  AND c.deleted_at IS NULL
                  AND c.is_active = 1
                  AND (t.tenant_id = :tenantId OR t.tenant_id IS NULL)
                  AND (COALESCE(t.is_private, 0) = 0 OR t.user_id = :userId)
                  {$extraFilters}
                  AND (
                    t.title LIKE :q1
                    OR t.content LIKE :q2
                    OR EXISTS (
                      SELECT 1 FROM posts p
                      WHERE p.thread_id = t.id
                        AND p.deleted_at IS NULL
                        AND p.content LIKE :q3
                    )
                  )
                {$orderClause}
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':tenantId', $tenantId, PDO::PARAM_INT);
        $stmt->bindValue(':userId', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':q1', $likeQuery, PDO::PARAM_STR);
        $stmt->bindValue(':q2', $likeQuery, PDO::PARAM_STR);
        $stmt->bindValue(':q3', $likeQuery, PDO::PARAM_STR);
        if ($categoryId !== null && $categoryId > 0) {
            $stmt->bindValue(':categoryId', $categoryId, PDO::PARAM_INT);
        }
        if ($author !== null && $author !== '') {
            $stmt->bindValue(':author', '%' . $author . '%', PDO::PARAM_STR);
        }
        if ($dateFrom !== null && $dateFrom !== '') {
            $stmt->bindValue(':dateFrom', $dateFrom . ' 00:00:00', PDO::PARAM_STR);
        }
        if ($dateTo !== null && $dateTo !== '') {
            $stmt->bindValue(':dateTo', $dateTo . ' 23:59:59', PDO::PARAM_STR);
        }
        if ($isRelevance) {
            $stmt->bindValue(':exactQ', $exactQuery, PDO::PARAM_STR);
            $stmt->bindValue(':phraseQ', $phraseQuery, PDO::PARAM_STR);
            $stmt->bindValue(':orderTitleQ', $likeQuery, PDO::PARAM_STR);
            $stmt->bindValue(':orderContentQ', $likeQuery, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
