<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Services\PostPageResolver;
use PDO;

final class SearchResultRowMapper
{
    public function mapRowsToResults(
        Connection|PDO|MemoryPdo $connection,
        SearchSnippetHelper $snippetHelper,
        array $rows,
        string $cleanQuery,
        string $likeQuery,
        int $threadPostsPerPage
    ): array {
        $anonFallback = (string)__('threads.anonymous_author');
        $results = [];

        $threadsNeedingPostMatch = [];
        foreach ($rows as $row) {
            $threadContent = localized_value((string)($row['content'] ?? ''));
            if (mb_stripos($threadContent, $cleanQuery, 0, 'UTF-8') === false) {
                $threadsNeedingPostMatch[] = (int)$row['id'];
            }
        }

        $batchPostMatches = !empty($threadsNeedingPostMatch)
            ? $snippetHelper->fetchBatchMatchingPosts($connection, $threadsNeedingPostMatch, $likeQuery, $cleanQuery)
            : [];

        foreach ($rows as $row) {
            $tId = (int)$row['id'];
            $threadContent = localized_value((string)($row['content'] ?? ''));
            $threadContentMatched = (mb_stripos($threadContent, $cleanQuery, 0, 'UTF-8') !== false);
            $matchingPostId = null;
            $targetPostNumber = null;
            $targetUrl = function_exists('route') ? route('threads.show', ['id' => $tId]) : "/threads/{$tId}";

            if ($threadContentMatched) {
                $snippet = $snippetHelper->buildSnippet($threadContent, $cleanQuery);
            } else {
                $postMatch = $batchPostMatches[$tId] ?? $snippetHelper->fetchMatchingPost($connection, $tId, $likeQuery, $cleanQuery);
                if ($postMatch !== null) {
                    $snippet = $postMatch['snippet'];
                    $matchingPostId = $postMatch['id'];
                    $targetPostNumber = $snippetHelper->calculatePostSequenceNumber($connection, $tId, $matchingPostId);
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
                'title' => localized_value((string)$row['title']),
                'snippet' => $snippet,
                'author_name' => !empty($row['author_name']) ? (string)$row['author_name'] : $anonFallback,
                'created_at' => (string)$row['created_at'],
                'target_url' => $targetUrl,
                'category_name' => localized_value((string)($row['category_name'] ?? '')),
                'post_number' => $targetPostNumber,
            ];
        }

        return $results;
    }
}
