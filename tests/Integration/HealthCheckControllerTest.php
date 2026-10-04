<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Http\Controllers\Api\HealthCheckController;
use App\Http\Psr7Request;
use PDO;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabaseLifecycle;

final class HealthCheckControllerTest extends TestCase
{
    private TestDatabaseLifecycle $lifecycle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lifecycle = new TestDatabaseLifecycle();
        $this->lifecycle->reset();
    }

    public function testLivenessEndpointReturns200Alive(): void
    {
        $controller = new HealthCheckController();
        $request = new Psr7Request('GET', '/liveness');

        $response = $controller->liveness($request);
        self::assertSame(200, $response->getStatusCode());

        $data = json_decode((string)$response->getBody(), true);
        self::assertIsArray($data);
        self::assertTrue($data['success']);
        self::assertSame('alive', $data['data']['status']);
        self::assertArrayHasKey('timestamp', $data['data']);
    }

    public function testReadinessEndpointReturns200WhenHealthy(): void
    {
        $controller = new HealthCheckController();
        $request = new Psr7Request('GET', '/readiness');

        $response = $controller->readiness($request);
        self::assertSame(200, $response->getStatusCode());

        $data = json_decode((string)$response->getBody(), true);
        self::assertIsArray($data);
        self::assertTrue($data['success']);
        self::assertSame('ready', $data['data']['status']);
        self::assertArrayHasKey('checks', $data['data']);
        self::assertTrue($data['data']['checks']['database']['status']);
        self::assertTrue($data['data']['checks']['storage']['status']);
        self::assertTrue($data['data']['checks']['cache']['status']);
        self::assertTrue($data['data']['checks']['queue']['status']);
    }

    public function testReadinessEndpointReturns503WhenDatabaseFails(): void
    {
        $failingProbe = $this->createMock(\App\Application\Contracts\ReadinessProbeInterface::class);
        $failingProbe->method('checks')->willReturn(['database' => false]);
        $controller = new HealthCheckController(null, $failingProbe);
        $request = new Psr7Request('GET', '/readiness');

        $response = $controller->readiness($request);
        self::assertSame(503, $response->getStatusCode());
    }

    public function testHealthEndpointReturnsServicesAndNoSensitiveLeak(): void
    {
        $controller = new HealthCheckController();
        $request = new Psr7Request('GET', '/health');

        $response = $controller->health($request);
        self::assertSame(200, $response->getStatusCode());

        $body = (string)$response->getBody();
        $data = json_decode($body, true);

        self::assertIsArray($data);
        self::assertTrue($data['success']);
        self::assertSame('healthy', $data['data']['status']);
        self::assertArrayHasKey('services', $data['data']);

        self::assertStringNotContainsString('password', strtolower($body));
        self::assertStringNotContainsString('secret', strtolower($body));
        self::assertStringNotContainsString('root', strtolower($body));
    }
}
