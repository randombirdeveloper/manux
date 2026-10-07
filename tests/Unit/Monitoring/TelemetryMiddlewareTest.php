<?php

declare(strict_types=1);

namespace Tests\Unit\Monitoring;

use App\Http\Middlewares\TelemetryMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Monitoring\Telemetry\RequestTelemetry;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class TelemetryMiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        RequestTelemetry::clear();
    }

    protected function tearDown(): void
    {
        RequestTelemetry::clear();
    }

    public function testMiddlewareAttachesHeadersAndRecordsTelemetry(): void
    {
        $middleware = new TelemetryMiddleware();
        $request = (new Psr7Request('GET', 'http://example.com/api/v1/threads'))
            ->withAttribute('route_name', 'api.v1.threads')
            ->withAttribute('tenant_id', 'tenant_test');

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                usleep(5000);
                return new Psr7Response(200, [], json_encode(['data' => []]) ?: '');
            }
        };

        $response = $middleware->process($request, $handler);

        self::assertTrue($response->hasHeader('X-Request-ID'));
        self::assertTrue($response->hasHeader('X-Response-Time'));

        $samples = RequestTelemetry::getSamples();
        self::assertCount(1, $samples);
        self::assertSame('api.v1.threads', $samples[0]['route']);
        self::assertSame('tenant_test', $samples[0]['tenant']);
        self::assertSame(200, $samples[0]['status']);
    }
}
