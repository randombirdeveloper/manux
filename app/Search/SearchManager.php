<?php

declare(strict_types=1);

namespace App\Search;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\SearchEngineInterface;
use App\Application\Contracts\SearchFallbackInterface;
use App\Application\Contracts\SearchQueryRecorderInterface;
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
        ?bool $fallbackToSql = null,
        private readonly ?SearchFallbackInterface $databaseFallback = null,
        private readonly ?SearchQueryRecorderInterface $queryRecorder = null
    ) {
        if ($driver instanceof EntityStoreInterface) {
            $this->store = $driver;
            $this->driver = null;
        } else {
            $this->driver = $driver;
            $this->store = $store instanceof EntityStoreInterface ? $store : (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : new \App\Infrastructure\Persistence\NullEntityStore());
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

    public function indexBatch(string $indexName, array $documents, int $batchSize = 100): bool
    {
        if ($this->driver === null || !$this->driver->isEnabled()) {
            return false;
        }

        $chunks = array_chunk($documents, max(1, $batchSize));
        $success = true;
        foreach ($chunks as $chunk) {
            if (!$this->driver->bulkIndex($indexName, $chunk)) {
                $success = false;
            }
        }

        return $success;
    }

    public function search(string $indexName, string $query, int $limit = 20): array
    {
        MetricsCollector::incrementCounter('search_requests_total');
        if ($this->driver !== null && $this->driver->isEnabled() && $this->driver->isHealthy()) {
            $results = $this->driver->search($indexName, $query, $limit);
            if ($results !== []) {
                $this->queryRecorder?->record($indexName, $query, count($results));
                return $results;
            }
        }

        if ($this->fallbackToSql) {
            MetricsCollector::incrementCounter('search_sql_fallback_total');
            $results = $this->searchSqlFallback($indexName, $query, $limit);
            $this->queryRecorder?->record($indexName, $query, count($results));
            return $results;
        }

        $this->logger?->warning(__('errors.search_lookup_failed'), ['index' => $indexName]);
        $this->queryRecorder?->record($indexName, $query, 0);
        return [];
    }

    private function searchSqlFallback(string $indexName, string $query, int $limit): array
    {
        $query = trim($query);
        if ($query === '') {
            return [];
        }

        if ($this->databaseFallback !== null) {
            return $this->databaseFallback->search($indexName, $query, $limit);
        }
        if (function_exists('app') && app()->has(SearchFallbackInterface::class)) {
            return app(SearchFallbackInterface::class)->search($indexName, $query, $limit);
        }

        $definitions = [
            'threads' => [Thread::class, ['title']],
            'posts' => [Post::class, ['content']],
            'users' => [User::class, ['username', 'email']],
            'categories' => [Category::class, ['name', 'description']],
        ];

        if (!isset($definitions[$indexName])) {
            return [];
        }

        [$entityClass, $fields] = $definitions[$indexName];
        $entities = $this->store->findBy($entityClass, [], ['id' => 'DESC'], $limit);
        $results = [];

        foreach ($entities as $entity) {
            foreach ($fields as $field) {
                $value = (string)($entity->{$field} ?? '');
                if (mb_stripos($value, $query) === false) {
                    continue;
                }
                $result = get_object_vars($entity);
                unset(
                    $result['password_hash'],
                    $result['two_factor_secret'],
                    $result['two_factor_recovery_codes'],
                    $result['remember_token'],
                    $result['email_verification_token'],
                    $result['password_reset_token']
                );
                $result['highlight'] = [$field => $this->createHighlight($value, $query)];
                $results[] = $result;
                break;
            }
        }

        return $results;
    }

    private function createHighlight(string $value, string $query): string
    {
        $position = mb_stripos($value, $query);
        if ($position === false) {
            return $value;
        }

        $start = max(0, $position - 60);
        return mb_substr($value, $start, min(180, mb_strlen($value) - $start));
    }
}
