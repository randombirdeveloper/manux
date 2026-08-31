<?php

declare(strict_types=1);

namespace App\Search;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\SearchEngineInterface;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Logging\Logger;
use App\Metrics\MetricsCollector;

final class SearchManager
{
    private readonly EntityStoreInterface $store;
    private readonly ?SearchEngineInterface $driver;
    private readonly bool $fallbackToSql;

    public function __construct(
        SearchEngineInterface|EntityStoreInterface|null $driver = null,
        EntityStoreInterface|string|null $store = null,
        private readonly ?Logger $logger = null,
        ?bool $fallbackToSql = null
    ) {
        if ($driver instanceof EntityStoreInterface) {
            $this->store = $driver;
            $this->driver = null;
        } else {
            $this->driver = $driver;
            $this->store = $store instanceof EntityStoreInterface ? $store : app(EntityStoreInterface::class);
        }
        $this->fallbackToSql = $fallbackToSql ?? $this->driver === null;
    }

    public function getDriver(): ?SearchEngineInterface
    {
        return $this->driver;
    }

    public function isHealthy(): bool
    {
        return $this->driver === null ? $this->fallbackToSql : $this->driver->isHealthy();
    }

    public function index(string $indexName, array $documents): bool
    {
        MetricsCollector::incrementCounter('search_index_requests_total');
        if ($this->driver === null || !$this->driver->isEnabled()) {
            return false;
        }

        return $this->driver->bulkIndex($indexName, $documents);
    }

    public function indexThread(array $document): bool
    {
        return $this->index('threads', [$document]);
    }

    public function search(string $indexName, string $query, int $limit = 20): array
    {
        MetricsCollector::incrementCounter('search_requests_total');
        if ($this->driver !== null && $this->driver->isEnabled() && $this->driver->isHealthy()) {
            $results = $this->driver->search($indexName, $query, $limit);
            if ($results !== []) {
                return $results;
            }
        }

        if ($this->fallbackToSql) {
            MetricsCollector::incrementCounter('search_sql_fallback_total');
            return $this->searchSqlFallback($indexName, $query, $limit);
        }

        $this->logger?->warning(__('errors.search_lookup_failed'), ['index' => $indexName]);
        return [];
    }

    private function searchSqlFallback(string $indexName, string $query, int $limit): array
    {
        $definitions = [
            'threads' => [Thread::class, ['title']],
            'posts' => [Post::class, ['content']],
            'users' => [User::class, ['username', 'email']],
            'categories' => [Category::class, ['name', 'description']],
        ];
        [$entityClass, $fields] = $definitions[$indexName] ?? $definitions['threads'];
        $results = [];

        foreach ($this->store->findAll($entityClass, [], ['id' => 'DESC']) as $entity) {
            foreach ($fields as $field) {
                if (mb_stripos((string)($entity->{$field} ?? ''), $query) === false) {
                    continue;
                }
                $results[] = get_object_vars($entity);
                break;
            }
            if (count($results) >= max(1, min($limit, 100))) {
                break;
            }
        }

        return $results;
    }
}
