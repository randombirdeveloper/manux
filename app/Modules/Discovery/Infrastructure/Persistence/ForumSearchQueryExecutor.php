<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Services\PostPageResolver;
use PDO;
use Throwable;

final class ForumSearchQueryExecutor
{
    public function search(
        Connection|PDO|MemoryPdo $connection,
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

        try {
            $total = $this->executeCount($connection, $tenantId, $currentUserId, $likeQuery, $categoryId, $author, $dateFrom, $dateTo, $hasSolution, $unanswered, $hasAttachments);
            if ($total === 0) {
                return $this->emptyResult($page, $perPage);
            }

            $totalPages = max(1, (int)ceil($total / $perPage));
            $rows = $this->executeFetch($connection, $tenantId, $currentUserId, $likeQuery, $sort, $perPage, $offset, $categoryId, $author, $dateFrom, $dateTo, $hasSolution, $unanswered, $hasAttachments);

            return [
                'results' => $this->mapRowsToResults($connection, $snippetHelper, $rows, $cleanQuery, $likeQuery, $threadPostsPerPage),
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

    private function buildBaseQuery(
        Connection|PDO|MemoryPdo $connection,
        int $tenantId,
        int $currentUserId,
        string $likeQuery,
        ?int $categoryId,
        ?string $author,
        ?string $dateFrom,
        ?string $dateTo,
        ?bool $hasSolution,
        ?bool $unanswered,
        ?bool $hasAttachments
    ): QueryBuilder {
        $builder = new QueryBuilder($connection);
        $builder->table('threads', 't')
            ->join('categories', 'c.id', '=', 't.category_id', 'c')
            ->leftJoin('users', 'u.id', '=', 't.user_id', 'u')
            ->whereNull('t.deleted_at')
            ->where('c.is_active', 1)
            ->where(function (QueryBuilder $q) use ($tenantId) {
                $q->where('t.tenant_id', $tenantId)->orWhereNull('t.tenant_id');
            })
            ->where(function (QueryBuilder $q) use ($currentUserId) {
                $q->where('t.is_private', 0)->orWhereNull('t.is_private')->orWhere('t.user_id', $currentUserId);
            });

        if ($categoryId !== null && $categoryId > 0) {
            $builder->where('t.category_id', $categoryId);
        }
        if ($author !== null && $author !== '') {
            $builder->whereLike('u.username', '%' . $author . '%');
        }
        if ($dateFrom !== null && $dateFrom !== '') {
            $builder->where('t.created_at', '>=', $dateFrom . ' 00:00:00');
        }
        if ($dateTo !== null && $dateTo !== '') {
            $builder->where('t.created_at', '<=', $dateTo . ' 23:59:59');
        }
        if ($hasSolution === true) {
            $builder->whereExists(function (QueryBuilder $sub) {
                $sub->table('posts', 'p_sol')
                    ->whereColumn('p_sol.thread_id', '=', 't.id')
                    ->where('p_sol.is_solution', 1)
                    ->whereNull('p_sol.deleted_at');
            });
        }
        if ($unanswered === true) {
            $builder->whereNotExists(function (QueryBuilder $sub) {
                $sub->table('posts', 'p_ans')
                    ->whereColumn('p_ans.thread_id', '=', 't.id')
                    ->whereNull('p_ans.deleted_at');
            });
        }
        if ($hasAttachments === true) {
            $builder->whereExists(function (QueryBuilder $sub) {
                $sub->table('attachments', 'att')
                    ->whereColumn('att.thread_id', '=', 't.id');
            });
        }

        $builder->where(function (QueryBuilder $q) use ($likeQuery) {
            $q->whereLike('t.title', $likeQuery)
                ->orWhereLike('t.content', $likeQuery)
                ->orWhere(function (QueryBuilder $subQ) use ($likeQuery) {
                    $subQ->whereExists(function (QueryBuilder $pSub) use ($likeQuery) {
                        $pSub->table('posts', 'p')
                            ->whereColumn('p.thread_id', '=', 't.id')
                            ->whereNull('p.deleted_at')
                            ->whereLike('p.content', $likeQuery);
                    });
                });
        });

        return $builder;
    }

    private function executeCount(
        Connection|PDO|MemoryPdo $connection,
        int $tenantId,
        int $currentUserId,
        string $likeQuery,
        ?int $categoryId,
        ?string $author,
        ?string $dateFrom,
        ?string $dateTo,
        ?bool $hasSolution,
        ?bool $unanswered,
        ?bool $hasAttachments
    ): int {
        $builder = $this->buildBaseQuery(
            $connection,
            $tenantId,
            $currentUserId,
            $likeQuery,
            $categoryId,
            $author,
            $dateFrom,
            $dateTo,
            $hasSolution,
            $unanswered,
            $hasAttachments
        );

        return $builder->countDistinct('t.id');
    }

    private function executeFetch(
        Connection|PDO|MemoryPdo $connection,
        int $tenantId,
        int $currentUserId,
        string $likeQuery,
        string $sort,
        int $perPage,
        int $offset,
        ?int $categoryId,
        ?string $author,
        ?string $dateFrom,
        ?string $dateTo,
        ?bool $hasSolution,
        ?bool $unanswered,
        ?bool $hasAttachments
    ): array {
        $builder = $this->buildBaseQuery(
            $connection,
            $tenantId,
            $currentUserId,
            $likeQuery,
            $categoryId,
            $author,
            $dateFrom,
            $dateTo,
            $hasSolution,
            $unanswered,
            $hasAttachments
        );

        $builder->select(
            't.id',
            't.title',
            't.slug',
            't.content',
            't.created_at',
            't.user_id',
            'u.username AS author_name',
            'c.id AS category_id',
            'c.name AS category_name',
            'c.slug AS category_slug'
        );

        if ($sort === 'oldest') {
            $builder->orderBy('t.created_at', 'asc')->orderBy('t.id', 'asc');
        } else {
            $builder->orderBy('t.created_at', 'desc')->orderBy('t.id', 'desc');
        }

        $builder->offset($offset)->limit($perPage);

        return $builder->get();
    }

    private function mapRowsToResults(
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
            $threadContent = (string)($row['content'] ?? '');
            if (mb_stripos($threadContent, $cleanQuery, 0, 'UTF-8') === false) {
                $threadsNeedingPostMatch[] = (int)$row['id'];
            }
        }

        $batchPostMatches = !empty($threadsNeedingPostMatch)
            ? $snippetHelper->fetchBatchMatchingPosts($connection, $threadsNeedingPostMatch, $likeQuery, $cleanQuery)
            : [];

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
