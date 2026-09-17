<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Http\Controllers\HealthController;
use App\Http\Psr7Request;
use App\Infrastructure\Monitoring\SystemReadinessProbe;
use App\Search\SearchManager;
use PDO;
use PHPUnit\Framework\TestCase;

final class HealthCheckApiTest extends TestCase
{
    public function testHealthEndpointReturnsOkStatus(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $conn = new Connection($pdo);
        $probe = new SystemReadinessProbe($conn, new SearchManager());
        $controller = new HealthController($probe);

        $request = new Psr7Request('GET', route_path('api.v1.health'));
        $response = $controller->health($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('application/json', $response->getHeaderLine('Content-Type'));

        $body = (string)$response->getBody();
        $data = json_decode($body, true);

        self::assertIsArray($data);
        self::assertSame('healthy', $data['status']);
        self::assertArrayHasKey('services', $data);
        self::assertArrayHasKey('database', $data['services']);
        self::assertSame('up', $data['services']['database']['status']);
        self::assertArrayHasKey('storage', $data['services']);
        self::assertArrayHasKey('uptime_seconds', $data);
        self::assertArrayHasKey('memory_mb', $data);
    }

    public function testHealthEndpointReturnsUnhealthyWhenDatabaseFails(): void
    {
        $pdo = new PDO('sqlite::memory:');
        $conn = new Connection($pdo);
        (new \App\Database\Schema\Schema($conn->getPdo()))->create('dummy', function (\App\Database\Schema\Blueprint $table): void {
            $table->id();
        });
        $probe = new SystemReadinessProbe($conn, new SearchManager());
        
        $mockProbe = $this->createMock(\App\Application\Contracts\ReadinessProbeInterface::class);
        $mockProbe->method('detailedChecks')->willReturn([
            'database' => ['status' => 'down', 'latency_ms' => 1.2],
            'search' => ['status' => 'up', 'latency_ms' => 0.5],
            'storage' => ['status' => 'up', 'latency_ms' => 0.1],
        ]);

        $controller = new HealthController($mockProbe);
        $request = new Psr7Request('GET', route_path('api.v1.health'));
        $response = $controller->health($request);

        self::assertSame(503, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);
        self::assertSame('unhealthy', $data['status']);
        self::assertSame('down', $data['services']['database']['status']);
    }
}
