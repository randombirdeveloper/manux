<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Modules\Discovery\Application\Port\OmniSearchQueryPortInterface;
use App\Modules\Discovery\Infrastructure\Persistence\DatabaseOmniSearchQueryPort;

final class UnifiedSearchService
{
    private OmniSearchQueryPortInterface $queryPort;

    public function __construct(?object $queryPort = null)
    {
        if ($queryPort instanceof OmniSearchQueryPortInterface) {
            $this->queryPort = $queryPort;
        } elseif ($queryPort !== null) {
            $this->queryPort = new DatabaseOmniSearchQueryPort($queryPort);
        } elseif (function_exists('app') && app()->has(OmniSearchQueryPortInterface::class)) {
            $this->queryPort = app(OmniSearchQueryPortInterface::class);
        } else {
            $this->queryPort = new DatabaseOmniSearchQueryPort();
        }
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
        $allowedCategories = isset($filters['allowed_categories']) && is_array($filters['allowed_categories'])
            ? $filters['allowed_categories']
            : null;

        $threads = $this->queryPort->searchThreads($likePattern, $tenantStr, $allowedCategories, $limit);
        foreach ($threads as $t) {
            $facetTypes['thread']++;
            $tTitle = localized_value((string)$t['title']);
            $items[] = [
                'type' => 'thread',
                'id' => (int)$t['id'],
                'title' => $tTitle,
                'snippet' => $this->createSnippet($tTitle, $cleanQuery),
                'url' => thread_url([
                    'id' => (int)$t['id'],
                    'slug' => (string)($t['slug'] ?? ''),
                    'title' => $tTitle,
                ]),
                'score' => 1.0,
                'category_id' => (int)($t['category_id'] ?? 0),
                'created_at' => (string)($t['created_at'] ?? ''),
            ];
        }

        $posts = $this->queryPort->searchPosts($likePattern, $tenantStr, $allowedCategories, $limit);
        foreach ($posts as $p) {
            $facetTypes['post']++;
            $threadId = (int)$p['thread_id'];
            $postId = (int)$p['id'];
            $items[] = [
                'type' => 'post',
                'id' => $postId,
                'title' => __('search_engine.omni_post_in_thread', ['id' => $threadId]),
                'snippet' => $this->createSnippet(localized_value((string)$p['content']), $cleanQuery),
                'url' => thread_url($threadId, [], 'post-' . $postId),
                'score' => 0.8,
                'created_at' => (string)($p['created_at'] ?? ''),
            ];
        }

        $animes = $this->queryPort->searchAnimeSchedules($likePattern, $tenantStr, $limit);
        foreach ($animes as $a) {
            $facetTypes['anime']++;
            $aTitle = localized_value((string)$a['title']);
            $items[] = [
                'type' => 'anime',
                'id' => (int)$a['id'],
                'title' => $aTitle,
                'snippet' => $this->createSnippet(localized_value((string)($a['synopsis'] ?? $aTitle)), $cleanQuery),
                'url' => '/anime/' . (int)$a['id'],
                'score' => 0.9,
                'created_at' => date('Y-m-d H:i:s'),
            ];
        }

        $users = $this->queryPort->searchUsers($likePattern, $limit);
        foreach ($users as $u) {
            $facetTypes['user']++;
            $username = (string)$u['username'];
            $userRowId = (int)$u['id'];
            $items[] = [
                'type' => 'user',
                'id' => $userRowId,
                'title' => $username,
                'snippet' => $username,
                'url' => route_path('user.profile', ['username' => $username, 'id' => (string)$userRowId]),
                'score' => 0.7,
                'created_at' => date('Y-m-d H:i:s'),
            ];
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
