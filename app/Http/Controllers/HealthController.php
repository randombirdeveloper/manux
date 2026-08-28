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

}
