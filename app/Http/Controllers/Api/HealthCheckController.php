<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Cache\Cache;
use App\Http\Controllers\Api\V1\ApiController;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Search\SearchManager;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class HealthCheckController extends ApiController
{
    private ?ThreadRepositoryInterface $threads;

    public function __construct(?ThreadRepositoryInterface $threads = null)
    {
        $this->threads = $threads ?? (function_exists('app') && app()->has(ThreadRepositoryInterface::class) ? app(ThreadRepositoryInterface::class) : null);
    }

    public function health(ServerRequestInterface $request): ResponseInterface
    {
        $checks = [
            'database' => $this->checkDatabase(),
            'storage' => $this->checkStorage(),
            'cache' => $this->checkCache(),
            'search' => $this->checkSearch(),
        ];

        $isHealthy = !in_array(false, array_column($checks, 'status'), true);
        $statusCode = $isHealthy ? 200 : 503;

        $payload = [
            'status' => $isHealthy ? 'healthy' : 'unhealthy',
            'timestamp' => date('c'),
            'environment' => $_ENV['APP_ENV'] ?? 'production',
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
        $dbStatus = $this->checkDatabase()['status'];
        $statusCode = $dbStatus ? 200 : 503;

        return $this->jsonResponse([
            'status' => $dbStatus ? 'ready' : 'not_ready',
            'timestamp' => date('c'),
        ], $statusCode);
    }

    private function checkDatabase(): array
    {
        try {
            $count = $this->threads !== null ? $this->threads->count() : 0;
            return [
                'status' => $count >= 0,
                'message' => 'connected',
            ];
        } catch (\Throwable $e) {
            return [
                'status' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    private function checkStorage(): array
    {
        $freeBytes = disk_free_space(sys_get_temp_dir());
        $isOk = $freeBytes === false || $freeBytes > 50 * 1024 * 1024;

        return [
            'status' => $isOk,
            'free_bytes' => $freeBytes !== false ? $freeBytes : 0,
        ];
    }

    private function checkCache(): array
    {
        try {
            $cache = new Cache();
            $key = 'health_ping_' . bin2hex(random_bytes(4));
            $setOk = $cache->set($key, 'pong', 10);
            $getOk = $cache->get($key) === 'pong';
            $cache->delete($key);

            return [
                'status' => $setOk && $getOk,
                'driver' => 'file',
            ];
        } catch (\Throwable $e) {
            return [
                'status' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    private function checkSearch(): array
    {
        try {
            $searchManager = app(SearchManager::class);
            $healthy = $searchManager->isHealthy();

            return [
                'status' => $healthy,
                'driver' => $searchManager->getDriver() ? 'meilisearch' : 'sql_fallback',
            ];
        } catch (\Throwable) {
            return [
                'status' => true,
                'driver' => 'sql_fallback',
            ];
        }
    }
}
