<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Http\Psr7Request;
use App\Monitoring\Telemetry\RequestTelemetry;
use App\Tenancy\TenantContext;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class TelemetryMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $startTime = microtime(true);
        $requestId = (string)$request->getHeaderLine('X-Request-ID');
        if ($requestId === '') {
            $requestId = bin2hex(random_bytes(16));
        }

        $requestWithId = $request->withAttribute('request_id', $requestId);

        $response = $handler->handle($requestWithId);

        $durationMs = (microtime(true) - $startTime) * 1000.0;
        $routeName = (string)($request->getAttribute('route_name') ?? ($request instanceof Psr7Request ? $request->getUri()->getPath() : '/'));
        $tenantId = (string)($request->getAttribute('tenant_id') ?? TenantContext::getTenantId());
        $method = $request->getMethod();
        $statusCode = $response->getStatusCode();

        RequestTelemetry::record(
            $routeName,
            $method,
            $statusCode,
            $durationMs,
            $tenantId,
            $requestId
        );

        return $response
            ->withHeader('X-Request-ID', $requestId)
            ->withHeader('X-Response-Time', sprintf('%.2fms', $durationMs));
    }
}
