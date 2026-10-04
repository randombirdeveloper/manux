<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\Contracts\ReadinessProbeInterface;
use App\Http\Psr7Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class HealthController
{
    public function __construct(private readonly ?ReadinessProbeInterface $readinessProbe = null)
    {
    }

    public function healthz(ServerRequestInterface $request): ResponseInterface
    {
        $response = new Psr7Response(200, ['Content-Type' => 'application/json']);
        $response->getBody()->write((string)json_encode([
            'status' => 'ok',
            'timestamp' => date('c'),
        ], JSON_UNESCAPED_UNICODE));
        return $response;
    }

    public function readyz(ServerRequestInterface $request): ResponseInterface
    {
        $checks = $this->readinessProbe?->checks() ?? [
            'database' => false,
            'search' => false,
            'storage' => false,
        ];

        $isReady = !in_array(false, array_values($checks), true);
        $status = $isReady ? 200 : 503;

        $response = new Psr7Response($status, ['Content-Type' => 'application/json']);
        $response->getBody()->write((string)json_encode([
            'status' => $isReady ? 'ready' : 'not_ready',
            'checks' => $checks,
            'timestamp' => date('c'),
        ], JSON_UNESCAPED_UNICODE));
        return $response;
    }

    public function health(ServerRequestInterface $request): ResponseInterface
    {
        $services = [];
        $isHealthy = true;

        if ($this->readinessProbe !== null) {
            $services = $this->readinessProbe->detailedChecks();
            foreach ($services as $svc) {
                if (($svc['status'] ?? '') !== 'up') {
                    $isHealthy = false;
                }
            }
        } else {
            $services = [
                'database' => ['status' => 'down', 'latency_ms' => 0.0],
            ];
            $isHealthy = false;
        }

        $statusCode = $isHealthy ? 200 : 503;
        $response = new Psr7Response($statusCode, ['Content-Type' => 'application/json']);

        $serverParams = $request->getServerParams();
        $startTime = isset($serverParams['REQUEST_TIME_FLOAT'])
            ? (float)$serverParams['REQUEST_TIME_FLOAT']
            : (isset($_SERVER['REQUEST_TIME_FLOAT']) ? (float)$_SERVER['REQUEST_TIME_FLOAT'] : microtime(true));

        $data = [
            'status' => $isHealthy ? 'healthy' : 'unhealthy',
            'services' => $services,
            'uptime_seconds' => (int)(microtime(true) - $startTime),
            'memory_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
            'timestamp' => date('c'),
        ];

        $response->getBody()->write((string)json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        return $response;
    }

    public function metrics(ServerRequestInterface $request): ResponseInterface
    {
        $serverParams = $request->getServerParams();
        $startTime = isset($serverParams['REQUEST_TIME_FLOAT'])
            ? (float)$serverParams['REQUEST_TIME_FLOAT']
            : (isset($_SERVER['REQUEST_TIME_FLOAT']) ? (float)$_SERVER['REQUEST_TIME_FLOAT'] : microtime(true));

        $data = [
            'timestamp' => date('c'),
            'uptime_seconds' => (int)(microtime(true) - $startTime),
            'memory_bytes' => memory_get_usage(true),
            'memory_mb' => round(memory_get_usage(true) / 1024 / 1024, 2),
            'memory_peak_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
            'php_version' => PHP_VERSION,
        ];

        $response = new Psr7Response(200, ['Content-Type' => 'application/json']);
        $response->getBody()->write((string)json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        return $response;
    }
}
