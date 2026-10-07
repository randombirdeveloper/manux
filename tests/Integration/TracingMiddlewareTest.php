<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Container;
use App\Http\Middlewares\TracingMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Logging\Logger;
use App\Metrics\MetricsCollector;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class TracingMiddlewareTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        MetricsCollector::reset();
    }

    protected function tearDown(): void
    {
        MetricsCollector::reset();
        parent::tearDown();
    }

    public function testGeneratesTraceAndSpanWhenMissing(): void
    {
        $middleware = new TracingMiddleware();
        $request = new Psr7Request('GET', '/test-route');

        $handler = new class () implements RequestHandlerInterface {
            public ?string $capturedTraceId = null;
            public ?string $capturedSpanId = null;

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->capturedTraceId = $request->getAttribute('trace_id');
                $this->capturedSpanId = $request->getAttribute('span_id');
                return new Psr7Response(200, [], 'OK');
            }
        };

        $response = $middleware->process($request, $handler);

        $this->assertNotEmpty($handler->capturedTraceId);
        $this->assertSame(32, strlen($handler->capturedTraceId));
        $this->assertNotEmpty($handler->capturedSpanId);
        $this->assertSame(16, strlen($handler->capturedSpanId));

        $this->assertSame($handler->capturedTraceId, $response->getHeaderLine('X-Trace-ID'));
        $this->assertSame($handler->capturedSpanId, $response->getHeaderLine('X-Span-ID'));
        $this->assertSame(1, MetricsCollector::getCounter('http_requests_total', ['method' => 'GET', 'status' => '200']));
    }

    public function testPropagatesIncomingTraceHeaders(): void
    {
        $middleware = new TracingMiddleware();
        $incomingTrace = '1234567890abcdef1234567890abcdef';
        $incomingSpan = 'abcdef1234567890';

        $request = (new Psr7Request('POST', '/api/action'))
            ->withHeader('X-Trace-ID', $incomingTrace)
            ->withHeader('X-Span-ID', $incomingSpan);

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(201, [], 'Created');
            }
        };

        $response = $middleware->process($request, $handler);

        $this->assertSame($incomingTrace, $response->getHeaderLine('X-Trace-ID'));
        $this->assertSame($incomingSpan, $response->getHeaderLine('X-Span-ID'));
        $this->assertSame(1, MetricsCollector::getCounter('http_requests_total', ['method' => 'POST', 'status' => '201']));
    }

    public function testParsesW3CTraceparentHeader(): void
    {
        $middleware = new TracingMiddleware();
        $traceparent = '00-4bf92f3577b34da6a3ce929d0e0e4736-00f067aa0ba902b7-01';

        $request = (new Psr7Request('GET', '/traceparent-test'))
            ->withHeader('traceparent', $traceparent);

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'OK');
            }
        };

        $response = $middleware->process($request, $handler);

        $this->assertSame('4bf92f3577b34da6a3ce929d0e0e4736', $response->getHeaderLine('X-Trace-ID'));
        $this->assertSame('00f067aa0ba902b7', $response->getHeaderLine('X-Span-ID'));
    }

    public function testPropagatesToLoggerWhenAvailable(): void
    {
        $container = Container::getInstance();
        $logger = new Logger();
        $container->instance(Logger::class, $logger);

        $middleware = new TracingMiddleware();
        $traceId = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';
        $request = (new Psr7Request('GET', '/log-trace'))->withHeader('X-Trace-ID', $traceId);

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'OK');
            }
        };

        $middleware->process($request, $handler);

        $capturedRecords = [];
        $loggerHandler = new class ($capturedRecords) implements \App\Logging\handlers\HandlerInterface {
            public function __construct(private array &$records)
            {
            }
            public function handle(string $level, string $message, array $context = []): void
            {
                $this->records[] = $context;
            }
        };
        $logger->addHandler($loggerHandler);
        $logger->info('Trace test message');

        $this->assertCount(1, $capturedRecords);
        $this->assertSame($traceId, $capturedRecords[0]['trace_id']);
        $this->assertSame($traceId, $capturedRecords[0]['request_id']);
    }
}
