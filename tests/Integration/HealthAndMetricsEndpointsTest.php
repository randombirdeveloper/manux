<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Contracts\ReadinessProbeInterface;
use App\Http\Controllers\HealthController;
use App\Http\Psr7Request;
use PHPUnit\Framework\TestCase;

final class StubReadinessProbe implements ReadinessProbeInterface
{
    public bool $ready = true;

    public function checks(): array
    {
        return [
            'database' => $this->ready,
            'search' => $this->ready,
            'storage' => $this->ready,
        ];
    }

    public function detailedChecks(): array
    {
        return [
            'database' => ['status' => $this->ready ? 'up' : 'down', 'latency_ms' => 1.2],
            'search' => ['status' => $this->ready ? 'up' : 'down', 'latency_ms' => 0.8],
            'storage' => ['status' => $this->ready ? 'up' : 'down', 'latency_ms' => 0.1],
        ];
    }
}

final class HealthAndMetricsEndpointsTest extends TestCase
{
    public function testHealthzReturns200Ok(): void
    {
        $controller = new HealthController();
        $request = new Psr7Request('GET', '/healthz');

        $response = $controller->healthz($request);
        self::assertSame(200, $response->getStatusCode());

        $body = (string)$response->getBody();
        $json = json_decode($body, true);
        self::assertSame('ok', $json['status']);
    }

    public function testReadyzReturns200WhenReady(): void
    {
        $probe = new StubReadinessProbe();
        $probe->ready = true;

        $controller = new HealthController($probe);
        $request = new Psr7Request('GET', '/readyz');

        $response = $controller->readyz($request);
        self::assertSame(200, $response->getStatusCode());

        $body = (string)$response->getBody();
        $json = json_decode($body, true);
        self::assertSame('ready', $json['status']);
    }

    public function testReadyzReturns503WhenNotReady(): void
    {
        $probe = new StubReadinessProbe();
        $probe->ready = false;

        $controller = new HealthController($probe);
        $request = new Psr7Request('GET', '/readyz');

        $response = $controller->readyz($request);
        self::assertSame(503, $response->getStatusCode());

        $body = (string)$response->getBody();
        $json = json_decode($body, true);
        self::assertSame('not_ready', $json['status']);
    }

    public function testMetricsReturnsSystemMetrics(): void
    {
        $controller = new HealthController();
        $request = new Psr7Request('GET', '/metrics');

        $response = $controller->metrics($request);
        self::assertSame(200, $response->getStatusCode());

        $body = (string)$response->getBody();
        $json = json_decode($body, true);
        self::assertArrayHasKey('uptime_seconds', $json);
        self::assertArrayHasKey('memory_mb', $json);
        self::assertArrayHasKey('php_version', $json);
    }
}
