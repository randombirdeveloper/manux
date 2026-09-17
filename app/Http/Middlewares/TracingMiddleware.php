<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Logging\Logger;
use App\Metrics\MetricsCollector;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class TracingMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $traceId = $this->resolveTraceId($request);
        $spanId = $this->resolveSpanId($request);

        $request = $request
            ->withAttribute('trace_id', $traceId)
            ->withAttribute('span_id', $spanId);

        if (function_exists('app')) {
            try {
                $app = app();
                if (method_exists($app, 'has') && method_exists($app, 'get') && $app->has(Logger::class)) {
                    $logger = $app->get(Logger::class);
                    if ($logger instanceof Logger) {
                        $logger->setTraceId($traceId);
                        $logger->setCorrelationId($traceId);
                    }
                }
            } catch (\Throwable $e) {
                $traceId = $traceId ?: bin2hex(random_bytes(16));
            }
        }

        $start = microtime(true);
        $response = $handler->handle($request);
        $durationMs = (microtime(true) - $start) * 1000.0;

        $method = $request->getMethod();
        $status = (string)$response->getStatusCode();
        MetricsCollector::incrementCounter('http_requests_total', 1, ['method' => $method, 'status' => $status]);
        MetricsCollector::observe('http_request_duration_ms', round($durationMs, 2), ['method' => $method, 'status' => $status]);

        return $response
            ->withHeader('X-Trace-ID', $traceId)
            ->withHeader('X-Span-ID', $spanId);
    }

    private function resolveTraceId(ServerRequestInterface $request): string
    {
        $traceHeader = $request->getHeaderLine('X-Trace-ID');
        if (!empty($traceHeader)) {
            return trim($traceHeader);
        }

        $traceParent = $request->getHeaderLine('traceparent');
        if (!empty($traceParent) && preg_match('/^[0-9a-f]{2}-([0-9a-f]{32})-[0-9a-f]{16}-[0-9a-f]{2}$/i', trim($traceParent), $matches)) {
            return strtolower($matches[1]);
        }

        return bin2hex(random_bytes(16));
    }

    private function resolveSpanId(ServerRequestInterface $request): string
    {
        $spanHeader = $request->getHeaderLine('X-Span-ID');
        if (!empty($spanHeader)) {
            return trim($spanHeader);
        }

        $traceParent = $request->getHeaderLine('traceparent');
        if (!empty($traceParent) && preg_match('/^[0-9a-f]{2}-[0-9a-f]{32}-([0-9a-f]{16})-[0-9a-f]{2}$/i', trim($traceParent), $matches)) {
            return strtolower($matches[1]);
        }

        return bin2hex(random_bytes(8));
    }
}
