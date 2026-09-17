<?php

declare(strict_types=1);

namespace App\Database\Search;

use App\Database\MemoryPdo;
use PDO;

final class DatabaseThreadSearcher
{
    public function search(
        PDO|MemoryPdo $pdo,
        int $threadId,
        int $tenantId,
        int $userId,
        string $likeQuery,
        int $limit,
        int $offset,
        string $sort = 'oldest',
        string $cleanQuery = ''
    ): array {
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

        $threadStmt = $pdo->prepare($threadSql);
        $threadStmt->bindValue(':threadId', $threadId, PDO::PARAM_INT);
        $threadStmt->bindValue(':tenantId', $tenantId, PDO::PARAM_INT);
        $threadStmt->bindValue(':userId', $userId, PDO::PARAM_INT);
        $threadStmt->execute();
        $threadRow = $threadStmt->fetch();

        if (!is_array($threadRow)) {
            return ['thread' => null, 'total' => 0, 'rows' => []];
        }

        $countSql = "SELECT COUNT(*)
                     FROM posts p
                     WHERE p.thread_id = :threadId
                       AND p.deleted_at IS NULL
                       AND p.content LIKE :q";

        $countStmt = $pdo->prepare($countSql);
        $countStmt->bindValue(':threadId', $threadId, PDO::PARAM_INT);
        $countStmt->bindValue(':q', $likeQuery, PDO::PARAM_STR);
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();

        if ($total === 0) {
            return ['thread' => $threadRow, 'total' => 0, 'rows' => []];
        }

        $exactQuery = $cleanQuery !== '' ? $cleanQuery : trim($likeQuery, '%');
        $phraseQuery = '%' . $exactQuery . '%';
        $isRelevance = $sort === 'relevance';

        $orderClause = match ($sort) {
            'newest' => 'ORDER BY p.id DESC',
            'relevance' => 'ORDER BY (CASE
                WHEN p.content LIKE :phraseQ THEN 1
                WHEN p.content LIKE :orderLikeQ THEN 2
                ELSE 3
            END) ASC, p.id ASC',
            default => 'ORDER BY p.id ASC',
        };

        $sql = "SELECT p.id, p.thread_id, p.content, p.created_at, p.user_id,
                       u.username AS author_name
                FROM posts p
                LEFT JOIN users u ON u.id = p.user_id
                WHERE p.thread_id = :threadId
                  AND p.deleted_at IS NULL
                  AND p.content LIKE :q
                {$orderClause}
                LIMIT :limit OFFSET :offset";

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':threadId', $threadId, PDO::PARAM_INT);
        $stmt->bindValue(':q', $likeQuery, PDO::PARAM_STR);
        if ($isRelevance) {
            $stmt->bindValue(':phraseQ', $phraseQuery, PDO::PARAM_STR);
            $stmt->bindValue(':orderLikeQ', $likeQuery, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'thread' => $threadRow,
            'total' => $total,
            'rows' => is_array($rows) ? $rows : [],
        ];
    }
}
