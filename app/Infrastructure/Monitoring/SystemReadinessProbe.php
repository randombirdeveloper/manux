<?php

declare(strict_types=1);

namespace App\Infrastructure\Monitoring;

use App\Application\Contracts\ReadinessProbeInterface;
use App\Database\Connection;
use App\Search\SearchManager;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use Throwable;

final class SystemReadinessProbe implements ReadinessProbeInterface
{
    public function __construct(
        private readonly Connection $connection,
        private readonly SearchManager $searchManager,
        private readonly ?CacheInterface $cache = null,
        private readonly ?LoggerInterface $logger = null
    ) {
    }

    public function checks(): array
    {
        return [
            'database' => $this->databaseIsReady(),
            'redis' => $this->cacheIsReady(),
            'search' => $this->searchIsReady(),
            'storage' => is_writable(\App\Core\Path::storage()),
        ];
    }

    public function detailedChecks(): array
    {
        $dbStart = microtime(true);
        $dbOk = $this->databaseIsReady();
        $dbLatency = round((microtime(true) - $dbStart) * 1000, 2);

        $cacheStart = microtime(true);
        $cacheOk = $this->cacheIsReady();
        $cacheLatency = round((microtime(true) - $cacheStart) * 1000, 2);

        $searchStart = microtime(true);
        $searchOk = $this->searchIsReady();
        $searchLatency = round((microtime(true) - $searchStart) * 1000, 2);

        $storageStart = microtime(true);
        $storageOk = is_writable(\App\Core\Path::storage());
        $storageLatency = round((microtime(true) - $storageStart) * 1000, 2);

        return [
            'database' => [
                'status' => $dbOk ? 'up' : 'down',
                'latency_ms' => $dbLatency,
            ],
            'redis' => [
                'status' => $cacheOk ? 'up' : 'down',
                'latency_ms' => $cacheLatency,
            ],
            'search' => [
                'status' => $searchOk ? 'up' : 'down',
                'latency_ms' => $searchLatency,
            ],
            'storage' => [
                'status' => $storageOk ? 'up' : 'down',
                'latency_ms' => $storageLatency,
            ],
        ];
    }

    private function databaseIsReady(): bool
    {
        try {
            return $this->connection->ping();
        } catch (Throwable $e) {
            $this->logger?->error($e->getMessage(), ['exception' => $e::class]);
            return false;
        }
    }

    private function cacheIsReady(): bool
    {
        try {
            if ($this->cache !== null) {
                return $this->cache->set('readiness_probe_ping', 'pong', 5);
            }
            return true;
        } catch (Throwable $e) {
            $this->logger?->error($e->getMessage(), ['exception' => $e::class]);
            return false;
        }
    }

    private function searchIsReady(): bool
    {
        return $this->searchManager->isHealthy();
    }
}

