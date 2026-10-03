<?php

declare(strict_types=1);

namespace Tests\Integration\Monitoring;

use App\Core\Config;
use App\Http\Controllers\MetricsController;
use App\Http\Psr7Request;
use App\Metrics\MetricsCollector;
use PHPUnit\Framework\TestCase;

final class MetricsControllerAuthTest extends TestCase
{
    protected function setUp(): void
    {
        MetricsCollector::reset();
        Config::set('telemetry.metrics_auth_token', 'super_secret_metrics_token_123');
    }

    protected function tearDown(): void
    {
        MetricsCollector::reset();
        Config::set('telemetry.metrics_auth_token', '');
    }

    public function testMetricsUnauthorizedWithoutToken(): void
    {
        $controller = new MetricsController();
        $request = new Psr7Request('GET', 'http://localhost/metrics');

        $response = $controller->index($request);
        self::assertSame(401, $response->getStatusCode());
    }

    public function testMetricsAuthorizedWithBearerHeader(): void
    {
        MetricsCollector::incrementCounter('http_requests_total', 5);

        $controller = new MetricsController();
        $request = (new Psr7Request('GET', 'http://localhost/metrics'))
            ->withHeader('Authorization', 'Bearer super_secret_metrics_token_123');

        $response = $controller->index($request);
        self::assertSame(200, $response->getStatusCode());

        $body = (string)$response->getBody();
        self::assertStringContainsString('http_requests_total', $body);
        self::assertStringContainsString('# TYPE http_requests_total counter', $body);
    }

    public function testMetricsAuthorizedWithQueryToken(): void
    {
        $controller = new MetricsController();
        $request = (new Psr7Request('GET', 'http://localhost/metrics?token=super_secret_metrics_token_123'))
            ->withQueryParams(['token' => 'super_secret_metrics_token_123']);

        $response = $controller->index($request);
        self::assertSame(200, $response->getStatusCode());
    }
}
