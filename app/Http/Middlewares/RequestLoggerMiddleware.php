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
            'uri' => $this->sanitizeUri((string)$request->getUri()),
            'status' => $response->getStatusCode(),
            'duration' => $durationMs,
        ]), [
            'correlation_id' => $correlationId,
            'duration_ms' => $durationMs,
            'status' => $response->getStatusCode(),
        ]);

        return $response->withHeader('X-Correlation-ID', $correlationId);
    }

    private function sanitizeUri(string $uri): string
    {
        $parts = parse_url($uri);
        $path = $parts['path'] ?? '/';
        if (empty($parts['query'])) {
            return $path;
        }

        parse_str($parts['query'], $query);
        $sensitiveKeys = ['token', 'signature', 'secret', 'password', 'code', 'email', 'csrf', 'api_key', 'key'];
        foreach ($sensitiveKeys as $key) {
            if (isset($query[$key])) {
                $query[$key] = 'REDACTED';
            }
        }

        return $path . '?' . http_build_query($query);
    }
}
