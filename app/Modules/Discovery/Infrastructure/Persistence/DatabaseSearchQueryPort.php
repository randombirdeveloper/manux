<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Modules\Discovery\Application\Port\SearchQueryPortInterface;
use App\Services\PostPageResolver;
use PDO;
use Throwable;

final class DatabaseSearchQueryPort implements SearchQueryPortInterface
{
    private PDO|MemoryPdo $pdo;

    public function __construct(?Connection $connection = null, PDO|MemoryPdo|null $pdo = null)
    {
        if ($pdo !== null) {
            $this->pdo = $pdo;
        } elseif ($connection !== null) {
            $this->pdo = $connection->getPdo();
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->pdo = app(Connection::class)->getPdo();
        } else {
            $this->pdo = (new Connection())->getPdo();
        }
    }

    public function searchForum(string $query, int $tenantId, ?int $userId, int $page = 1, int $perPage = 20): array
    {
        $cleanQuery = trim($query);
        if ($cleanQuery === '') {
            return [
                'results' => [],
                'total' => 0,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => 0,
            ];
        }

        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $offset = ($page - 1) * $perPage;
        $likeQuery = '%' . $cleanQuery . '%';
        $currentUserId = $userId ?? 0;

        try {
            $countSql = "SELECT COUNT(DISTINCT t.id)
                         FROM threads t
                         JOIN categories c ON c.id = t.category_id
                         WHERE t.deleted_at IS NULL
                           AND c.deleted_at IS NULL
                           AND c.is_active = 1
                           AND (t.tenant_id = :tenantId OR t.tenant_id IS NULL)
                           AND (COALESCE(c.is_private, 0) = 0)
                           AND (COALESCE(t.is_private, 0) = 0 OR t.user_id = :userId)
                           AND (
                             t.title LIKE :q
                             OR t.content LIKE :q
                             OR EXISTS (
                               SELECT 1 FROM posts p
                               WHERE p.thread_id = t.id
                                 AND p.deleted_at IS NULL
                                 AND p.content LIKE :q
                             )
                           )";

            $countStmt = $this->pdo->prepare($countSql);
            $countStmt->bindValue(':tenantId', $tenantId, PDO::PARAM_INT);
            $countStmt->bindValue(':userId', $currentUserId, PDO::PARAM_INT);
            $countStmt->bindValue(':q', $likeQuery, PDO::PARAM_STR);
            $countStmt->execute();
            $total = (int)$countStmt->fetchColumn();

            if ($total === 0) {
                return [
                    'results' => [],
                    'total' => 0,
                    'page' => $page,
                    'per_page' => $perPage,
                    'total_pages' => 0,
                ];
            }

            $totalPages = max(1, (int)ceil($total / $perPage));

            $sql = "SELECT t.id, t.title, t.slug, t.content, t.created_at, t.user_id,
                           u.username AS author_name,
                           c.id AS category_id, c.name AS category_name, c.slug AS category_slug
                    FROM threads t
                    JOIN categories c ON c.id = t.category_id
                    LEFT JOIN users u ON u.id = t.user_id
                    WHERE t.deleted_at IS NULL
                      AND c.deleted_at IS NULL
                      AND c.is_active = 1
                      AND (t.tenant_id = :tenantId OR t.tenant_id IS NULL)
                      AND (COALESCE(c.is_private, 0) = 0)
                      AND (COALESCE(t.is_private, 0) = 0 OR t.user_id = :userId)
                      AND (
                        t.title LIKE :q
                        OR t.content LIKE :q
                        OR EXISTS (
                          SELECT 1 FROM posts p
                          WHERE p.thread_id = t.id
                            AND p.deleted_at IS NULL
                            AND p.content LIKE :q
                        )
                      )
                    ORDER BY t.created_at DESC, t.id DESC
                    LIMIT :limit OFFSET :offset";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':tenantId', $tenantId, PDO::PARAM_INT);
            $stmt->bindValue(':userId', $currentUserId, PDO::PARAM_INT);
            $stmt->bindValue(':q', $likeQuery, PDO::PARAM_STR);
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $anonFallback = (string)__('threads.anonymous_author');
            $results = [];
            foreach ($rows as $row) {
                $tId = (int)$row['id'];
                $snippet = $this->buildSnippet((string)$row['content'], $cleanQuery);
                if ($snippet === '') {
                    $postSnippet = $this->fetchMatchingPostSnippet($tId, $likeQuery, $cleanQuery);
                    if ($postSnippet !== '') {
                        $snippet = $postSnippet;
                    }
                }

                $targetUrl = function_exists('route')
                    ? route('threads.show', ['id' => $tId])
                    : "/threads/{$tId}";

                $results[] = [
                    'type' => 'thread',
                    'thread_id' => $tId,
                    'post_id' => null,
                    'title' => (string)$row['title'],
                    'snippet' => $snippet,
                    'author_name' => !empty($row['author_name']) ? (string)$row['author_name'] : $anonFallback,
                    'created_at' => (string)$row['created_at'],
                    'target_url' => $targetUrl,
                    'category_name' => (string)($row['category_name'] ?? ''),
                    'post_number' => null,
                ];
            }

            return [
                'results' => $results,
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => $totalPages,
            ];
        } catch (Throwable $e) {
            error_log('[DatabaseSearchQueryPort] searchForum failed: ' . $e->getMessage());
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

    public function searchThread(int $threadId, string $query, int $tenantId, ?int $userId, int $page = 1, int $perPage = 20): array
    {
        $cleanQuery = trim($query);
        if ($cleanQuery === '' || $threadId <= 0) {
            return [
                'results' => [],
                'total' => 0,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => 0,
            ];
        }

        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $offset = ($page - 1) * $perPage;
        $likeQuery = '%' . $cleanQuery . '%';
        $currentUserId = $userId ?? 0;

        try {
            $threadSql = "SELECT t.id, t.title, t.slug, t.user_id, t.is_private,
                                 c.name AS category_name
                          FROM threads t
                          JOIN categories c ON c.id = t.category_id
                          WHERE t.id = :threadId
                            AND t.deleted_at IS NULL
                            AND c.deleted_at IS NULL
                            AND c.is_active = 1
                            AND (t.tenant_id = :tenantId OR t.tenant_id IS NULL)
                            AND (COALESCE(c.is_private, 0) = 0)
                            AND (COALESCE(t.is_private, 0) = 0 OR t.user_id = :userId)
                          LIMIT 1";

            $threadStmt = $this->pdo->prepare($threadSql);
            $threadStmt->bindValue(':threadId', $threadId, PDO::PARAM_INT);
            $threadStmt->bindValue(':tenantId', $tenantId, PDO::PARAM_INT);
            $threadStmt->bindValue(':userId', $currentUserId, PDO::PARAM_INT);
            $threadStmt->execute();
            $threadRow = $threadStmt->fetch(PDO::FETCH_ASSOC);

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

            $threadTitle = (string)$threadRow['title'];
            $categoryName = (string)$threadRow['category_name'];

            $countSql = "SELECT COUNT(*)
                         FROM posts p
                         WHERE p.thread_id = :threadId
                           AND p.deleted_at IS NULL
                           AND p.content LIKE :q";

            $countStmt = $this->pdo->prepare($countSql);
            $countStmt->bindValue(':threadId', $threadId, PDO::PARAM_INT);
            $countStmt->bindValue(':q', $likeQuery, PDO::PARAM_STR);
            $countStmt->execute();
            $total = (int)$countStmt->fetchColumn();

            if ($total === 0) {
                return [
                    'results' => [],
                    'total' => 0,
                    'page' => $page,
                    'per_page' => $perPage,
                    'total_pages' => 0,
                ];
            }

            $totalPages = max(1, (int)ceil($total / $perPage));

            $sql = "SELECT p.id, p.thread_id, p.content, p.created_at, p.user_id,
                           u.username AS author_name
                    FROM posts p
                    LEFT JOIN users u ON u.id = p.user_id
                    WHERE p.thread_id = :threadId
                      AND p.deleted_at IS NULL
                      AND p.content LIKE :q
                    ORDER BY p.id ASC
                    LIMIT :limit OFFSET :offset";

            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':threadId', $threadId, PDO::PARAM_INT);
            $stmt->bindValue(':q', $likeQuery, PDO::PARAM_STR);
            $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $anonFallback = (string)__('threads.anonymous_author');
            $results = [];

            foreach ($rows as $row) {
                $pId = (int)$row['id'];
                $snippet = $this->buildSnippet((string)$row['content'], $cleanQuery);

                $postNumber = $this->calculatePostSequenceNumber($threadId, $pId);
                $postPage = PostPageResolver::calculatePageFromSequence($postNumber, $perPage);

                $baseUrl = function_exists('route')
                    ? route('threads.show', ['id' => $threadId])
                    : "/threads/{$threadId}";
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

            return [
                'results' => $results,
                'total' => $total,
                'page' => $page,
                'per_page' => $perPage,
                'total_pages' => $totalPages,
            ];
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

    private function calculatePostSequenceNumber(int $threadId, int $postId): int
    {
        try {
            $seqStmt = $this->pdo->prepare("SELECT COUNT(*) FROM posts WHERE thread_id = :threadId AND id <= :postId AND deleted_at IS NULL");
            $seqStmt->bindValue(':threadId', $threadId, PDO::PARAM_INT);
            $seqStmt->bindValue(':postId', $postId, PDO::PARAM_INT);
            $seqStmt->execute();
            return max(1, (int)$seqStmt->fetchColumn());
        } catch (Throwable) {
            return 1;
        }
    }

    private function fetchMatchingPostSnippet(int $threadId, string $likeQuery, string $cleanQuery): string
    {
        try {
            $stmt = $this->pdo->prepare("SELECT content FROM posts WHERE thread_id = :threadId AND deleted_at IS NULL AND content LIKE :q ORDER BY id ASC LIMIT 1");
            $stmt->bindValue(':threadId', $threadId, PDO::PARAM_INT);
            $stmt->bindValue(':q', $likeQuery, PDO::PARAM_STR);
            $stmt->execute();
            $content = (string)$stmt->fetchColumn();
            return $this->buildSnippet($content, $cleanQuery);
        } catch (Throwable) {
            return '';
        }
    }

    private function buildSnippet(string $content, string $query, int $length = 180): string
    {
        $plain = trim(preg_replace('/\s+/', ' ', strip_tags($content)) ?? '');
        if ($plain === '') {
            return '';
        }

        $pos = mb_stripos($plain, $query, 0, 'UTF-8');
        if ($pos === false) {
            return mb_substr($plain, 0, $length, 'UTF-8') . (mb_strlen($plain, 'UTF-8') > $length ? '…' : '');
        }

        $half = (int)floor($length / 2);
        $start = max(0, $pos - $half);
        $snippet = mb_substr($plain, $start, $length, 'UTF-8');

        $prefix = $start > 0 ? '…' : '';
        $suffix = ($start + $length) < mb_strlen($plain, 'UTF-8') ? '…' : '';

        return $prefix . $snippet . $suffix;
    }
}
