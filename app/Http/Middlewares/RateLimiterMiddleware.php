<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Cache\Cache;
use App\Http\Psr7Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class RateLimiterMiddleware implements MiddlewareInterface
{
    private Cache $cache;
    private int $maxAttempts;
    private int $decaySeconds;

    public function __construct(?Cache $cache = null, int $maxAttempts = 60, int $decaySeconds = 60)
    {
        $this->cache = $cache ?? new Cache();
        $this->maxAttempts = $maxAttempts;
        $this->decaySeconds = $decaySeconds;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $clientIp = $request->getServerParams()['REMOTE_ADDR'] ?? '127.0.0.1';
        $key = 'rate_limit_' . md5($clientIp . '_' . $request->getRequestTarget());

        $hits = (int)$this->cache->get($key, 0);

        if ($hits >= $this->maxAttempts) {
            $response = new Psr7Response(429, ['Content-Type' => ['application/json']]);
            $response->getBody()->write(json_encode([
                'error' => __('error.too_many_requests'),
                'retry_after' => $this->decaySeconds,
            ], JSON_UNESCAPED_UNICODE));

            return $response
                ->withHeader('X-RateLimit-Limit', (string)$this->maxAttempts)
                ->withHeader('X-RateLimit-Remaining', '0')
                ->withHeader('X-RateLimit-Reset', (string)(time() + $this->decaySeconds))
                ->withHeader('Retry-After', (string)$this->decaySeconds);
        }

        $hits++;
        $this->cache->set($key, $hits, $this->decaySeconds);

        $response = $handler->handle($request);

        $remaining = max(0, $this->maxAttempts - $hits);

        return $response
            ->withHeader('X-RateLimit-Limit', (string)$this->maxAttempts)
            ->withHeader('X-RateLimit-Remaining', (string)$remaining)
            ->withHeader('X-RateLimit-Reset', (string)(time() + $this->decaySeconds));
    }
}
