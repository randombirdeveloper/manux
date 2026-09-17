<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Infrastructure\Persistence;

use App\Database\MemoryPdo;
use PDO;
use Throwable;

final class SearchSnippetHelper
{
    public function buildSnippet(string $content, string $query, int $length = 180): string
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

    public function fetchMatchingPost(PDO|MemoryPdo $pdo, int $threadId, string $likeQuery, string $cleanQuery): ?array
    {
        try {
            $stmt = $pdo->prepare("SELECT id, content FROM posts WHERE thread_id = :threadId AND deleted_at IS NULL AND content LIKE :q ORDER BY id ASC LIMIT 1");
            $stmt->bindValue(':threadId', $threadId, PDO::PARAM_INT);
            $stmt->bindValue(':q', $likeQuery, PDO::PARAM_STR);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!is_array($row) || empty($row['content'])) {
                return null;
            }
            $snippet = $this->buildSnippet((string)$row['content'], $cleanQuery);
            return [
                'id' => (int)$row['id'],
                'snippet' => $snippet,
            ];
        } catch (Throwable) {
            return null;
        }
    }

    public function calculatePostSequenceNumber(PDO|MemoryPdo $pdo, int $threadId, int $postId): int
    {
        try {
            $seqStmt = $pdo->prepare("SELECT COUNT(*) FROM posts WHERE thread_id = :threadId AND id <= :postId AND deleted_at IS NULL");
            $seqStmt->bindValue(':threadId', $threadId, PDO::PARAM_INT);
            $seqStmt->bindValue(':postId', $postId, PDO::PARAM_INT);
            $seqStmt->execute();
            return max(1, (int)$seqStmt->fetchColumn());
        } catch (Throwable) {
            return 1;
        }
    }

    public function calculateBatchPostSequenceNumbers(PDO|MemoryPdo $pdo, int $threadId, array $postIds): array
    {
        if (empty($postIds)) {
            return [];
        }

        try {
            $cleanIds = array_values(array_filter(array_map('intval', $postIds), static fn(int $id): bool => $id > 0));
            if (empty($cleanIds)) {
                return [];
            }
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
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $results[(int)$row['id']] = max(1, (int)$row['seq_num']);
            }
            return $results;
        } catch (Throwable) {
            return [];
        }
    }
}
