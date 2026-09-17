<?php

declare(strict_types=1);

namespace App\Database\Search;

use App\Database\MemoryPdo;
use PDO;
use Throwable;

final class DatabaseSearchPostHelper
{
    public function fetchBatchMatchingPosts(PDO|MemoryPdo $pdo, array $threadIds, string $likeQuery): array
    {
        $cleanIds = array_values(array_filter(array_map('intval', $threadIds), static fn(int $id): bool => $id > 0));
        if (empty($cleanIds)) {
            return [];
        }

        try {
            $inClause = implode(',', $cleanIds);
            $sql = "SELECT p.id, p.thread_id, p.content
                    FROM posts p
                    WHERE p.thread_id IN ({$inClause})
                      AND p.deleted_at IS NULL
                      AND p.content LIKE :q
                    ORDER BY p.thread_id ASC, p.id ASC";

            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':q', $likeQuery, PDO::PARAM_STR);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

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

    public function fetchMatchingPost(PDO|MemoryPdo $pdo, int $threadId, string $likeQuery): ?array
    {
        try {
            $stmt = $pdo->prepare(
                "SELECT id, content FROM posts WHERE thread_id = :threadId AND deleted_at IS NULL AND content LIKE :q ORDER BY id ASC LIMIT 1"
            );
            $stmt->bindValue(':threadId', $threadId, PDO::PARAM_INT);
            $stmt->bindValue(':q', $likeQuery, PDO::PARAM_STR);
            $stmt->execute();
            $row = $stmt->fetch();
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

    public function calculateBatchPostSequenceNumbers(PDO|MemoryPdo $pdo, int $threadId, array $postIds): array
    {
        $cleanIds = array_values(array_filter(array_map('intval', $postIds), static fn(int $id): bool => $id > 0));
        if (empty($cleanIds)) {
            return [];
        }

        try {
            $inClause = implode(',', $cleanIds);
            $sql = "SELECT p.id, COUNT(p2.id) AS seq_num
                    FROM posts p
                    LEFT JOIN posts p2 ON p2.thread_id = p.thread_id AND p2.id <= p.id AND p2.deleted_at IS NULL
                    WHERE p.thread_id = :threadId AND p.id IN ({$inClause}) AND p.deleted_at IS NULL
                    GROUP BY p.id";

            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':threadId', $threadId, PDO::PARAM_INT);
            $stmt->execute();
            $results = [];
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                $results[(int)$row['id']] = max(1, (int)$row['seq_num']);
            }
            return $results;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function calculatePostSequenceNumber(PDO|MemoryPdo $pdo, int $threadId, int $postId): int
    {
        try {
            $seqStmt = $pdo->prepare(
                "SELECT COUNT(*) FROM posts WHERE thread_id = :threadId AND id <= :postId AND deleted_at IS NULL"
            );
            $seqStmt->bindValue(':threadId', $threadId, PDO::PARAM_INT);
            $seqStmt->bindValue(':postId', $postId, PDO::PARAM_INT);
            $seqStmt->execute();
            return max(1, (int)$seqStmt->fetchColumn());
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return 1;
        }
    }

    public function getActiveCategories(PDO|MemoryPdo $pdo, int $tenantId): array
    {
        try {
            $sql = "SELECT id, name, slug
                    FROM categories
                    WHERE is_active = 1
                      AND deleted_at IS NULL
                      AND (tenant_id = :tenantId OR tenant_id IS NULL)
                    ORDER BY name ASC";
            $stmt = $pdo->prepare($sql);
            $stmt->bindValue(':tenantId', $tenantId, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return is_array($rows) ? $rows : [];
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return [];
        }
    }
}
