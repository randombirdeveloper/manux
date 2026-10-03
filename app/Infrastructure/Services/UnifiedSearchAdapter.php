<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\SearchEngineInterface;
use App\Application\Contracts\SearchQueryPortInterface;
use App\Application\Contracts\VisibilityPolicyInterface;
use App\Database\Search\DatabaseSearchService;
use App\Domain\Policies\ContentVisibilityPolicy;
use App\Search\MeilisearchDriver;

final class UnifiedSearchAdapter implements SearchQueryPortInterface
{
    private SearchEngineInterface $searchEngine;
    private DatabaseSearchService $dbSearchService;
    private VisibilityPolicyInterface $visibilityPolicy;

    public function __construct(
        ?SearchEngineInterface $searchEngine = null,
        ?DatabaseSearchService $dbSearchService = null,
        ?VisibilityPolicyInterface $visibilityPolicy = null
    ) {
        $this->searchEngine = $searchEngine ?? (function_exists('app') && app()->has(SearchEngineInterface::class) ? app(SearchEngineInterface::class) : new MeilisearchDriver());
        $this->dbSearchService = $dbSearchService ?? (function_exists('app') && app()->has(DatabaseSearchService::class) ? app(DatabaseSearchService::class) : new DatabaseSearchService());
        $this->visibilityPolicy = $visibilityPolicy ?? new ContentVisibilityPolicy();
    }

    public function query(
        string $searchTerm,
        string $tenantId = 'default',
        ?int $userId = null,
        int $userRoleId = 1,
        array $filters = [],
        int $limit = 20,
        int $offset = 0
    ): array {
        $effectiveUserId = $userId ?? 0;
        $cleanTerm = trim($searchTerm);
        if ($cleanTerm === '') {
            return [
                'total' => 0,
                'items' => [],
                'engine' => 'none',
            ];
        }

        $results = [];
        $engineUsed = 'sql';

        if ($this->searchEngine->isEnabled() && $this->searchEngine->isHealthy()) {
            $rawMeili = $this->searchEngine->search('threads', $cleanTerm, $limit);
            if (!empty($rawMeili)) {
                $results = $rawMeili;
                $engineUsed = 'meilisearch';
            }
        }

        if (empty($results)) {
            $numericTenant = $tenantId === 'default' ? 1 : 1;
            $dbResults = $this->dbSearchService->searchForum(
                $numericTenant,
                $effectiveUserId,
                '%' . $cleanTerm . '%',
                $limit,
                $offset,
                isset($filters['category_id']) ? (int)$filters['category_id'] : null,
                (string)($filters['sort'] ?? 'relevance'),
                $cleanTerm
            );

            $results = (array)($dbResults['results'] ?? []);
            $engineUsed = 'sql';
        }

        $filtered = $this->visibilityPolicy->filterBatch(
            $effectiveUserId,
            $userRoleId,
            $results,
            $tenantId,
            ['tenant_id' => $tenantId]
        );

        return [
            'total' => count($filtered),
            'items' => array_slice($filtered, 0, $limit),
            'engine' => $engineUsed,
            'tenant_id' => $tenantId,
        ];
    }
}
