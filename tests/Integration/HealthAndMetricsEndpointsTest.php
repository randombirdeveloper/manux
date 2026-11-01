<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Contracts\ReadinessProbeInterface;
use App\Database\Connection;
use App\Http\Controllers\HealthController;
use App\Http\Psr7Request;
use App\Infrastructure\Monitoring\SystemReadinessProbe;
use App\Search\SearchManager;
use PDO;
use PHPUnit\Framework\TestCase;

final class HealthAndMetricsEndpointsTest extends TestCase
{
    private function createStubProbe(bool $ready): ReadinessProbeInterface
    {
        return new class ($ready) implements ReadinessProbeInterface {
            public function __construct(public bool $ready)
            {
            }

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
        };
    }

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
        $controller = new HealthController($this->createStubProbe(true));
        $request = new Psr7Request('GET', '/readyz');

        $response = $controller->readyz($request);
        self::assertSame(200, $response->getStatusCode());

        $body = (string)$response->getBody();
        $json = json_decode($body, true);
        self::assertSame('ready', $json['status']);
    }

    public function testReadyzReturns503WhenNotReady(): void
    {
        $controller = new HealthController($this->createStubProbe(false));
        $request = new Psr7Request('GET', '/readyz');

        $response = $controller->readyz($request);
        self::assertSame(503, $response->getStatusCode());

        $body = (string)$response->getBody();
        $json = json_decode($body, true);
        self::assertSame('not_ready', $json['status']);
    }

    public function testHealthEndpointReturnsOkAndUnhealthyStatuses(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $conn = new Connection($pdo);
        $probe = new SystemReadinessProbe($conn, new SearchManager());
        $controller = new HealthController($probe);

        $request = new Psr7Request('GET', route_path('api.v1.health'));
        $response = $controller->health($request);

        self::assertSame(200, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);
        self::assertSame('healthy', $data['status']);
        self::assertSame('up', $data['services']['database']['status']);

        $unhealthyController = new HealthController($this->createStubProbe(false));
        $unhealthyResponse = $unhealthyController->health($request);
        self::assertSame(503, $unhealthyResponse->getStatusCode());
        $unhealthyData = json_decode((string)$unhealthyResponse->getBody(), true);
        self::assertSame('unhealthy', $unhealthyData['status']);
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
