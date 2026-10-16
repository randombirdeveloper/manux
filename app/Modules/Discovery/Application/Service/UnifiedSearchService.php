<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Database\Connection;
use App\Database\Query\QueryBuilder;
use Throwable;

final class UnifiedSearchService
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? (function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : new Connection());
    }

    public function searchOmni(string $query, string|int $tenantId = 'default', ?int $userId = null, int $limit = 20, array $filters = []): array
    {
        $startTime = microtime(true);
        $cleanQuery = trim($query);

        if ($cleanQuery === '') {
            return [
                'query' => '',
                'total' => 0,
                'items' => [],
                'facets' => [
                    'types' => ['thread' => 0, 'post' => 0, 'anime' => 0, 'lore' => 0, 'user' => 0],
                ],
                'execution_time_ms' => 0.0,
            ];
        }

        $likePattern = '%' . $cleanQuery . '%';
        $items = [];
        $facetTypes = [
            'thread' => 0,
            'post' => 0,
            'anime' => 0,
            'lore' => 0,
            'user' => 0,
        ];

        $tenantStr = (string)$tenantId;
        $allowedCategories = $filters['allowed_categories'] ?? null;

        try {
            $qb = (new QueryBuilder($this->connection))
                ->table('threads')
                ->select('id', 'title', 'slug', 'user_id', 'category_id', 'views', 'created_at', 'updated_at')
                ->where(function (QueryBuilder $q) use ($likePattern): void {
                    $q->where('title', 'LIKE', $likePattern)
                      ->orWhere('content', 'LIKE', $likePattern);
                })
                ->where('is_locked', 0);

            if ($tenantStr !== 'default' && $tenantStr !== '0' && $tenantStr !== '') {
                $qb->where(function (QueryBuilder $q) use ($tenantStr): void {
                    $q->where('tenant_id', '=', $tenantStr)
                      ->orWhere('tenant_id', '=', (int)$tenantStr);
                });
            }

            if (is_array($allowedCategories) && !empty($allowedCategories)) {
                $qb->whereIn('category_id', $allowedCategories);
            }

            $threads = $qb->orderBy('updated_at', 'DESC')
                ->limit($limit)
                ->get();

            foreach ($threads as $t) {
                $facetTypes['thread']++;
                $tTitle = localized_value((string)$t['title']);
                $items[] = [
                    'type' => 'thread',
                    'id' => (int)$t['id'],
                    'title' => $tTitle,
                    'snippet' => $this->createSnippet($tTitle, $cleanQuery),
                    'url' => '/thread/' . ($t['slug'] ?: $t['id']),
                    'score' => 1.0,
                    'category_id' => (int)($t['category_id'] ?? 0),
                    'created_at' => (string)($t['created_at'] ?? ''),
                ];
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }

        try {
            $qb = (new QueryBuilder($this->connection))
                ->table('posts')
                ->select('id', 'thread_id', 'user_id', 'content', 'created_at')
                ->where('content', 'LIKE', $likePattern);

            $posts = $qb->orderBy('created_at', 'DESC')
                ->limit($limit)
                ->get();

            foreach ($posts as $p) {
                $facetTypes['post']++;
                $items[] = [
                    'type' => 'post',
                    'id' => (int)$p['id'],
                    'title' => 'Post in Thread #' . $p['thread_id'],
                    'snippet' => $this->createSnippet(localized_value((string)$p['content']), $cleanQuery),
                    'url' => '/thread/' . $p['thread_id'] . '#post-' . $p['id'],
                    'score' => 0.8,
                    'created_at' => (string)($p['created_at'] ?? ''),
                ];
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }

        try {
            $qb = (new QueryBuilder($this->connection))
                ->table('anime_airing_schedules')
                ->select('id', 'title', 'romaji_title', 'broadcast_day', 'synopsis', 'banner_url')
                ->where(function (QueryBuilder $q) use ($likePattern): void {
                    $q->where('title', 'LIKE', $likePattern)
                      ->orWhere('romaji_title', 'LIKE', $likePattern)
                      ->orWhere('synopsis', 'LIKE', $likePattern);
                });

            $animes = $qb->limit($limit)->get();

            foreach ($animes as $a) {
                $facetTypes['anime']++;
                $aTitle = localized_value((string)$a['title']);
                $items[] = [
                    'type' => 'anime',
                    'id' => (int)$a['id'],
                    'title' => $aTitle,
                    'snippet' => $this->createSnippet(localized_value((string)($a['synopsis'] ?? $aTitle)), $cleanQuery),
                    'url' => '/anime/' . $a['id'],
                    'score' => 0.9,
                    'created_at' => date('Y-m-d H:i:s'),
                ];
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }

        try {
            $qb = (new QueryBuilder($this->connection))
                ->table('users')
                ->select('id', 'username')
                ->where('username', 'LIKE', $likePattern)
                ->where('status', '=', 1);

            $users = $qb->limit($limit)->get();

            foreach ($users as $u) {
                $facetTypes['user']++;
                $items[] = [
                    'type' => 'user',
                    'id' => (int)$u['id'],
                    'title' => (string)$u['username'],
                    'snippet' => (string)$u['username'],
                    'url' => '/profile/' . $u['id'],
                    'score' => 0.7,
                    'created_at' => date('Y-m-d H:i:s'),
                ];
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }

        usort($items, static function (array $a, array $b): int {
            if ($a['score'] === $b['score']) {
                return strcmp((string)$b['created_at'], (string)$a['created_at']);
            }
            return $a['score'] < $b['score'] ? 1 : -1;
        });

        $finalItems = array_slice($items, 0, $limit);
        $execTime = (microtime(true) - $startTime) * 1000.0;

        return [
            'query' => $cleanQuery,
            'total' => count($items),
            'items' => $finalItems,
            'facets' => [
                'types' => $facetTypes,
            ],
            'execution_time_ms' => round($execTime, 2),
        ];
    }

    private function createSnippet(string $content, string $query): string
    {
        $clean = strip_tags(localized_value($content));
        $pos = mb_stripos($clean, $query, 0, 'UTF-8');
        if ($pos === false) {
            return mb_substr($clean, 0, 120, 'UTF-8');
        }

        $start = max(0, $pos - 40);
        $snippet = mb_substr($clean, $start, 120, 'UTF-8');
        return ($start > 0 ? '...' : '') . $snippet . (mb_strlen($clean, 'UTF-8') > $start + 120 ? '...' : '');
    }
}
