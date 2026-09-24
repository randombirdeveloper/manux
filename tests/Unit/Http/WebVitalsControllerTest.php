<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Http\Controllers\Api\V1\WebVitalsController;
use App\Http\Psr7Request;
use PHPUnit\Framework\TestCase;

final class WebVitalsControllerTest extends TestCase
{
    private WebVitalsController $controller;

    protected function setUp(): void
    {
        $this->controller = new WebVitalsController();
    }

    public function testCollectValidMetric(): void
    {
        $payload = (string)json_encode([
            'metric' => 'LCP',
            'value' => 1250.5,
            'rating' => 'good',
            'route' => 'threads.show',
            'device_class' => 'desktop',
        ]);

        $request = new Psr7Request('POST', '/api/v1/telemetry/web-vitals', ['Content-Type' => 'application/json'], $payload);
        $response = $this->controller->collect($request);

        $this->assertSame(200, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);
        $this->assertTrue($data['success']);
        $this->assertTrue($data['data']['recorded']);
        $this->assertSame('LCP', $data['data']['metric']);
    }

    public function testCollectValidFcpMetric(): void
    {
        $payload = (string)json_encode([
            'metric' => 'FCP',
            'value' => 1100.2,
            'rating' => 'good',
            'route' => 'home',
            'device_class' => 'desktop',
        ]);

        $request = new Psr7Request('POST', '/api/v1/telemetry/web-vitals', ['Content-Type' => 'application/json'], $payload);
        $response = $this->controller->collect($request);

        $this->assertSame(200, $response->getStatusCode());
        $data = json_decode((string)$response->getBody(), true);
        $this->assertTrue($data['success']);
        $this->assertTrue($data['data']['recorded']);
        $this->assertSame('FCP', $data['data']['metric']);
    }

    public function testCollectInvalidMetricReturns422(): void
    {
        $payload = (string)json_encode([
            'metric' => 'INVALID_METRIC',
            'value' => 100,
        ]);

        $request = new Psr7Request('POST', '/api/v1/telemetry/web-vitals', ['Content-Type' => 'application/json'], $payload);
        $response = $this->controller->collect($request);

        $this->assertSame(422, $response->getStatusCode());
    }

    public function testCollectInvalidValueReturns422(): void
    {
        $payload = (string)json_encode([
            'metric' => 'CLS',
            'value' => 'not_numeric',
        ]);

        $request = new Psr7Request('POST', '/api/v1/telemetry/web-vitals', ['Content-Type' => 'application/json'], $payload);
        $response = $this->controller->collect($request);

        $this->assertSame(422, $response->getStatusCode());
    }
}
