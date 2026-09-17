<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Infrastructure\Persistence;

use App\Database\MemoryPdo;
use App\Services\PostPageResolver;
use PDO;
use Throwable;

final class ForumSearchQueryExecutor
{
    public function search(
        PDO|MemoryPdo $pdo,
        SearchSnippetHelper $snippetHelper,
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
        $cleanQuery = trim($query);
        if ($cleanQuery === '') {
            return $this->emptyResult($page, $perPage);
        }

        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $offset = ($page - 1) * $perPage;
        $likeQuery = '%' . $cleanQuery . '%';
        $currentUserId = $userId ?? 0;
        $extraFilters = $this->buildExtraFilters($categoryId, $author, $dateFrom, $dateTo, $hasSolution, $unanswered, $hasAttachments);

        try {
            $total = $this->executeCount($pdo, $tenantId, $currentUserId, $likeQuery, $extraFilters, $categoryId, $author, $dateFrom, $dateTo);
            if ($total === 0) {
                return $this->emptyResult($page, $perPage);
            }

            $totalPages = max(1, (int)ceil($total / $perPage));
            $rows = $this->executeFetch($pdo, $tenantId, $currentUserId, $likeQuery, $extraFilters, $sort, $perPage, $offset, $categoryId, $author, $dateFrom, $dateTo);

            return [
                'results' => $this->mapRowsToResults($pdo, $snippetHelper, $rows, $cleanQuery, $likeQuery, $threadPostsPerPage),
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => $totalPages,
            ];
        } catch (Throwable $e) {
            error_log('[DatabaseSearchQueryPort] searchForum failed: ' . $e->getMessage());
            return $this->emptyResult($page, $perPage, 'search_failed');
        }
    }

    private function emptyResult(int $page, int $perPage, ?string $error = null): array
    {
        $res = ['results' => [], 'total' => 0, 'page' => $page, 'per_page' => $perPage, 'total_pages' => 0];
        if ($error !== null) {
            $res['error'] = $error;
        }
        return $res;
    }

    private function buildExtraFilters(
        ?int $categoryId,
        ?string $author,
        ?string $dateFrom,
        ?string $dateTo,
        ?bool $hasSolution,
        ?bool $unanswered,
        ?bool $hasAttachments
    ): string {
        $extra = '';
        if ($categoryId !== null && $categoryId > 0) {
            $extra .= ' AND t.category_id = :categoryId';
        }
        if ($author !== null && $author !== '') {
            $extra .= ' AND u.username LIKE :author';
        }
        if ($dateFrom !== null && $dateFrom !== '') {
            $extra .= ' AND t.created_at >= :dateFrom';
        }
        if ($dateTo !== null && $dateTo !== '') {
            $extra .= ' AND t.created_at <= :dateTo';
        }
        if ($hasSolution === true) {
            $extra .= ' AND EXISTS (SELECT 1 FROM posts p_sol WHERE p_sol.thread_id = t.id AND p_sol.is_solution = 1 AND p_sol.deleted_at IS NULL)';
        }
        if ($unanswered === true) {
            $extra .= ' AND NOT EXISTS (SELECT 1 FROM posts p_ans WHERE p_ans.thread_id = t.id AND p_ans.deleted_at IS NULL)';
        }
        if ($hasAttachments === true) {
            $extra .= ' AND EXISTS (SELECT 1 FROM attachments att WHERE att.thread_id = t.id)';
        }
        return $extra;
    }

    private function executeCount(
        PDO|MemoryPdo $pdo,
        int $tenantId,
        int $currentUserId,
        string $likeQuery,
        string $extraFilters,
        ?int $categoryId,
        ?string $author,
        ?string $dateFrom,
        ?string $dateTo
    ): int {
        $countSql = "SELECT COUNT(DISTINCT t.id)
                     FROM threads t
                     JOIN categories c ON c.id = t.category_id
                     LEFT JOIN users u ON u.id = t.user_id
                     WHERE t.deleted_at IS NULL AND c.deleted_at IS NULL AND c.is_active = 1
                       AND (t.tenant_id = :tenantId OR t.tenant_id IS NULL)
                       AND (COALESCE(t.is_private, 0) = 0 OR t.user_id = :userId)
                       {$extraFilters}
                       AND (t.title LIKE :q1 OR t.content LIKE :q2 OR EXISTS (
                         SELECT 1 FROM posts p WHERE p.thread_id = t.id AND p.deleted_at IS NULL AND p.content LIKE :q3
                       ))";

        $stmt = $pdo->prepare($countSql);
        $this->bindCommonParams($stmt, $tenantId, $currentUserId, $likeQuery, $categoryId, $author, $dateFrom, $dateTo);
        $stmt->execute();
        return (int)$stmt->fetchColumn();
    }

    private function executeFetch(
        PDO|MemoryPdo $pdo,
        int $tenantId,
        int $currentUserId,
        string $likeQuery,
        string $extraFilters,
        string $sort,
        int $perPage,
        int $offset,
        ?int $categoryId,
        ?string $author,
        ?string $dateFrom,
        ?string $dateTo
    ): array {
        $orderClause = match ($sort) {
            'newest' => 'ORDER BY t.created_at DESC, t.id DESC',
            'oldest' => 'ORDER BY t.created_at ASC, t.id ASC',
            default => 'ORDER BY t.created_at DESC, t.id DESC',
        };

        $sql = "SELECT t.id, t.title, t.slug, t.content, t.created_at, t.user_id,
                       u.username AS author_name,
                       c.id AS category_id, c.name AS category_name, c.slug AS category_slug
                FROM threads t
                JOIN categories c ON c.id = t.category_id
                LEFT JOIN users u ON u.id = t.user_id
                WHERE t.deleted_at IS NULL AND c.deleted_at IS NULL AND c.is_active = 1
                  AND (t.tenant_id = :tenantId OR t.tenant_id IS NULL)
                  AND (COALESCE(t.is_private, 0) = 0 OR t.user_id = :userId)
                  {$extraFilters}
                  AND (t.title LIKE :q1 OR t.content LIKE :q2 OR EXISTS (
                    SELECT 1 FROM posts p WHERE p.thread_id = t.id AND p.deleted_at IS NULL AND p.content LIKE :q3
                  ))
                {$orderClause}
                LIMIT :limit OFFSET :offset";

        $stmt = $pdo->prepare($sql);
        $this->bindCommonParams($stmt, $tenantId, $currentUserId, $likeQuery, $categoryId, $author, $dateFrom, $dateTo);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    private function bindCommonParams(
        $stmt,
        int $tenantId,
        int $currentUserId,
        string $likeQuery,
        ?int $categoryId,
        ?string $author,
        ?string $dateFrom,
        ?string $dateTo
    ): void {
        $stmt->bindValue(':tenantId', $tenantId, PDO::PARAM_INT);
        $stmt->bindValue(':userId', $currentUserId, PDO::PARAM_INT);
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
    }

    private function mapRowsToResults(
        PDO|MemoryPdo $pdo,
        SearchSnippetHelper $snippetHelper,
        array $rows,
        string $cleanQuery,
        string $likeQuery,
        int $threadPostsPerPage
    ): array {
        $anonFallback = (string)__('threads.anonymous_author');
        $results = [];

        foreach ($rows as $row) {
            $tId = (int)$row['id'];
            $threadContent = (string)($row['content'] ?? '');
            $threadContentMatched = (mb_stripos($threadContent, $cleanQuery, 0, 'UTF-8') !== false);
            $matchingPostId = null;
            $targetPostNumber = null;
            $targetUrl = function_exists('route') ? route('threads.show', ['id' => $tId]) : "/threads/{$tId}";

            if ($threadContentMatched) {
                $snippet = $snippetHelper->buildSnippet($threadContent, $cleanQuery);
            } else {
                $postMatch = $snippetHelper->fetchMatchingPost($pdo, $tId, $likeQuery, $cleanQuery);
                if ($postMatch !== null) {
                    $snippet = $postMatch['snippet'];
                    $matchingPostId = $postMatch['id'];
                    $targetPostNumber = $snippetHelper->calculatePostSequenceNumber($pdo, $tId, $matchingPostId);
                    $targetPage = PostPageResolver::calculatePageFromSequence($targetPostNumber, $threadPostsPerPage);
                    $baseUrl = function_exists('route') ? route('threads.show', ['id' => $tId]) : "/threads/{$tId}";
                    $targetUrl = "{$baseUrl}?page={$targetPage}#post-{$matchingPostId}";
                } else {
                    $snippet = $snippetHelper->buildSnippet($threadContent, $cleanQuery);
                }
            }

            $results[] = [
                'type' => 'thread',
                'thread_id' => $tId,
                'post_id' => $matchingPostId,
                'matching_post_id' => $matchingPostId,
                'title' => (string)$row['title'],
                'snippet' => $snippet,
                'author_name' => !empty($row['author_name']) ? (string)$row['author_name'] : $anonFallback,
                'created_at' => (string)$row['created_at'],
                'target_url' => $targetUrl,
                'category_name' => (string)($row['category_name'] ?? ''),
                'post_number' => $targetPostNumber,
            ];
        }

        return $results;
    }
}
