<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Logging\Logger;

class RequestLoggerMiddleware
{
    private Logger $logger;

    public function __construct(?Logger $logger = null)
    {
        $this->logger = $logger ?? new Logger();
    }

    public function process(Psr7Request $request, callable $next): Psr7Response
    {
        $startTime = microtime(true);
        $correlationId = $request->getHeaderLine('X-Correlation-ID') ?: bin2hex(random_bytes(8));

        $response = $next($request);

        $durationMs = round((microtime(true) - $startTime) * 1000, 2);

        $this->logger->info(__('messages.http_request_completed', [
            'method' => $request->getMethod(),
            'uri' => (string)$request->getUri(),
            'status' => $response->getStatusCode(),
            'duration' => $durationMs,
        ]), [
            'correlation_id' => $correlationId,
            'duration_ms' => $durationMs,
            'status' => $response->getStatusCode(),
        ]);

        return $response->withHeader('X-Correlation-ID', $correlationId);
    }
}
