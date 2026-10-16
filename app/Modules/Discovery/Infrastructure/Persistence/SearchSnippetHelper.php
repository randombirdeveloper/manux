<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\Expression;
use App\Database\Query\JoinClause;
use App\Database\Query\QueryBuilder;
use PDO;
use Throwable;

final class SearchSnippetHelper
{
    public function buildSnippet(string $content, string $query, int $length = 180): string
    {
        $localized = localized_value($content);
        $plain = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode($localized, ENT_QUOTES | ENT_HTML5, 'UTF-8'))) ?? '');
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

    public function fetchBatchMatchingPosts(Connection|PDO|MemoryPdo $pdo, array $threadIds, string $likeQuery, string $cleanQuery): array
    {
        if (empty($threadIds)) {
            return [];
        }

        try {
            $builder = new QueryBuilder($pdo);
            $rows = $builder->table('posts')
                ->select('id', 'thread_id', 'content')
                ->whereIn('thread_id', $threadIds)
                ->whereNull('deleted_at')
                ->whereLike('content', $likeQuery)
                ->orderBy('id', 'asc')
                ->get();

            $matches = [];
            foreach ($rows as $row) {
                $tId = (int)$row['thread_id'];
                if (!isset($matches[$tId])) {
                    $matches[$tId] = [
                        'id' => (int)$row['id'],
                        'snippet' => $this->buildSnippet((string)$row['content'], $cleanQuery),
                    ];
                }
            }
            return $matches;
        } catch (Throwable) {
            return [];
        }
    }

    public function fetchMatchingPost(Connection|PDO|MemoryPdo $pdo, int $threadId, string $likeQuery, string $cleanQuery): ?array
    {
        try {
            $builder = new QueryBuilder($pdo);
            $row = $builder->table('posts')
                ->select('id', 'content')
                ->where('thread_id', $threadId)
                ->whereNull('deleted_at')
                ->whereLike('content', $likeQuery)
                ->orderBy('id', 'asc')
                ->first();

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

    public function calculatePostSequenceNumber(Connection|PDO|MemoryPdo $pdo, int $threadId, int $postId): int
    {
        try {
            $builder = new QueryBuilder($pdo);
            $count = $builder->table('posts')
                ->where('thread_id', $threadId)
                ->where('id', '<=', $postId)
                ->whereNull('deleted_at')
                ->count();

            return max(1, $count);
        } catch (Throwable) {
            return 1;
        }
    }

    public function calculateBatchPostSequenceNumbers(Connection|PDO|MemoryPdo $pdo, int $threadId, array $postIds): array
    {
        if (empty($postIds)) {
            return [];
        }

        try {
            $cleanIds = array_values(array_filter(array_map('intval', $postIds), static fn (int $id): bool => $id > 0));
            if (empty($cleanIds)) {
                return [];
            }

            $builder = new QueryBuilder($pdo);
            $rows = $builder->table('posts', 'p')
                ->select('p.id', new Expression('COUNT(p2.id) AS seq_num'))
                ->leftJoin('posts', function (JoinClause $join) {
                    $join->on('p2.thread_id', '=', 'p.thread_id')
                        ->on('p2.id', '<=', 'p.id')
                        ->whereNull('p2.deleted_at');
                }, null, null, 'p2')
                ->where('p.thread_id', $threadId)
                ->whereIn('p.id', $cleanIds)
                ->whereNull('p.deleted_at')
                ->groupBy('p.id')
                ->get();

            $results = [];
            foreach ($rows as $row) {
                $results[(int)$row['id']] = max(1, (int)$row['seq_num']);
            }
            return $results;
        } catch (Throwable) {
            return [];
        }
    }
}
