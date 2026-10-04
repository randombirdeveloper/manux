<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Application\Contracts\ReadinessProbeInterface;
use App\Cache\Cache;
use App\Core\Container;
use App\Core\Path;
use App\Http\Controllers\Api\V1\ApiController;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Search\SearchManager;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class HealthCheckController extends ApiController
{
    private ?ThreadRepositoryInterface $threads;
    private ?ReadinessProbeInterface $probe;

    public function __construct(
        ?ThreadRepositoryInterface $threads = null,
        ?ReadinessProbeInterface $probe = null
    ) {
        $container = Container::getInstance();
        $this->threads = $threads ?? ($container !== null && $container->has(ThreadRepositoryInterface::class) ? $container->get(ThreadRepositoryInterface::class) : null);
        $this->probe = $probe ?? ($container !== null && $container->has(ReadinessProbeInterface::class) ? $container->get(ReadinessProbeInterface::class) : null);
    }

    public function health(ServerRequestInterface $request): ResponseInterface
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'storage' => $this->checkStorage(),
            'cache' => $this->checkCache(),
            'queue' => $this->checkQueue(),
            'search' => $this->checkSearch(),
        ];

        $isHealthy = !in_array(false, array_column($checks, 'status'), true);
        $statusCode = $isHealthy ? 200 : 503;

        $payload = [
            'status' => $isHealthy ? 'healthy' : 'unhealthy',
            'timestamp' => date('c'),
            'environment' => (string)($_ENV['APP_ENV'] ?? 'production'),
            'services' => $checks,
        ];

        return $this->jsonResponse($payload, $statusCode);
    }

    public function liveness(ServerRequestInterface $request): ResponseInterface
    {
        return $this->jsonResponse([
            'status' => 'alive',
            'timestamp' => date('c'),
        ], 200);
    }

    public function readiness(ServerRequestInterface $request): ResponseInterface
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'storage' => $this->checkStorage(),
            'cache' => $this->checkCache(),
            'queue' => $this->checkQueue(),
        ];

        $isReady = !in_array(false, array_column($checks, 'status'), true);
        $statusCode = $isReady ? 200 : 503;

        return $this->jsonResponse([
            'status' => $isReady ? 'ready' : 'not_ready',
            'timestamp' => date('c'),
            'checks' => $checks,
        ], $statusCode);
    }

    private function checkDatabase(): array
    {
        try {
            if ($this->probe !== null) {
                $checks = $this->probe->checks();
                $isOk = !empty($checks['database']);
                return [
                    'status' => $isOk,
                    'code' => $isOk ? 'OK' : 'ERR_DB_UNAVAILABLE',
                ];
            }

            if ($this->threads !== null) {
                $count = $this->threads->count();
                return [
                    'status' => $count >= 0,
                    'code' => 'OK',
                ];
            }

            return [
                'status' => true,
                'code' => 'OK',
            ];
        } catch (\Throwable) {
            return [
                'status' => false,
                'code' => 'ERR_DB_CONNECTION_FAILED',
            ];
        }
    }

    private function checkStorage(): array
    {
        try {
            $storageDir = Path::storage();
            if (!is_dir($storageDir)) {
                @mkdir($storageDir, 0775, true);
            }

            $testFile = $storageDir . DIRECTORY_SEPARATOR . '.health_' . bin2hex(random_bytes(4));
            $written = @file_put_contents($testFile, 'ok') !== false;
            if ($written) {
                @unlink($testFile);
            }

            $freeBytes = disk_free_space($storageDir);
            $hasSpace = $freeBytes === false || $freeBytes > 10 * 1024 * 1024;

            return [
                'status' => $written && $hasSpace,
                'code' => ($written && $hasSpace) ? 'OK' : 'ERR_STORAGE_UNWRITABLE',
            ];
        } catch (\Throwable) {
            return [
                'status' => false,
                'code' => 'ERR_STORAGE_CHECK_FAILED',
            ];
        }
    }

    private function checkCache(): array
    {
        $driver = strtolower((string)($_ENV['CACHE_DRIVER'] ?? 'file'));

        try {
            $container = Container::getInstance();
            $cache = ($container !== null && $container->has(\Psr\SimpleCache\CacheInterface::class))
                ? $container->get(\Psr\SimpleCache\CacheInterface::class)
                : new Cache();

            $key = 'health_ping_' . bin2hex(random_bytes(4));
            $setOk = $cache->set($key, 'pong', 10);
            $getOk = $cache->get($key) === 'pong';
            $cache->delete($key);

            return [
                'status' => $setOk && $getOk,
                'driver' => $driver,
                'code' => ($setOk && $getOk) ? 'OK' : 'ERR_CACHE_OPERATION_FAILED',
            ];
        } catch (\Throwable) {
            return [
                'status' => false,
                'driver' => $driver,
                'code' => 'ERR_CACHE_UNAVAILABLE',
            ];
        }
    }

    private function checkQueue(): array
    {
        $driver = strtolower((string)($_ENV['QUEUE_DRIVER'] ?? 'sync'));

        if ($driver === 'sync') {
            return [
                'status' => true,
                'driver' => 'sync',
                'code' => 'OK',
            ];
        }

        if ($driver === 'file') {
            $queueDir = Path::storage('framework/queue');
            if (!is_dir($queueDir)) {
                @mkdir($queueDir, 0775, true);
            }
            $writable = is_dir($queueDir) && is_writable($queueDir);
            return [
                'status' => $writable,
                'driver' => 'file',
                'code' => $writable ? 'OK' : 'ERR_QUEUE_STORAGE_UNWRITABLE',
            ];
        }

        if ($driver === 'database') {
            return [
                'status' => $this->checkDatabase()['status'],
                'driver' => 'database',
                'code' => $this->checkDatabase()['code'],
            ];
        }

        try {
            $container = Container::getInstance();
            if ($container !== null && $container->has(\App\Queue\QueueInterface::class)) {
                $queueDriver = $container->get(\App\Queue\QueueInterface::class);
                return [
                    'status' => $queueDriver !== null,
                    'driver' => $driver,
                    'code' => 'OK',
                ];
            }

            return [
                'status' => true,
                'driver' => $driver,
                'code' => 'OK',
            ];
        } catch (\Throwable) {
            return [
                'status' => false,
                'driver' => $driver,
                'code' => 'ERR_QUEUE_UNAVAILABLE',
            ];
        }
    }

    private function checkSearch(): array
    {
        $driver = strtolower((string)($_ENV['SEARCH_DRIVER'] ?? 'sql'));

        try {
            $container = Container::getInstance();
            if ($container !== null && $container->has(SearchManager::class)) {
                $searchManager = $container->get(SearchManager::class);
                $healthy = $searchManager->isHealthy();
                return [
                    'status' => $healthy,
                    'driver' => $driver,
                    'code' => $healthy ? 'OK' : 'ERR_SEARCH_UNHEALTHY',
                ];
            }

            return [
                'status' => true,
                'driver' => $driver,
                'code' => 'OK',
            ];
        } catch (\Throwable) {
            return [
                'status' => false,
                'driver' => $driver,
                'code' => 'ERR_SEARCH_FAILED',
            ];
        }
    }
}
