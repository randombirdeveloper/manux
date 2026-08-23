<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Cache\CacheInterface;
use App\Http\Psr7Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class IdempotencyMiddleware implements MiddlewareInterface
{
    private static array $inMemoryCache = [];
    private ?CacheInterface $cache;
    private int $ttl;

    public function __construct(?CacheInterface $cache = null, int $ttl = 86400)
    {
        $this->cache = $cache;
        $this->ttl = $ttl;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $method = strtoupper($request->getMethod());
        if (!in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            return $handler->handle($request);
        }

        $idempotencyKey = $request->getHeaderLine('Idempotency-Key');
        if (empty($idempotencyKey)) {
            return $handler->handle($request);
        }

        $cacheKey = 'idempotency:' . md5($idempotencyKey);

        // 1. Check in-memory / cache
        $cached = $this->getCachedResponse($cacheKey);
        if ($cached !== null) {
            return $cached->withHeader('X-Cache-Hit', 'Idempotency');
        }

        // 2. Process request
        $response = $handler->handle($request);

        // 3. Cache successful or client-error responses
        if ($response->getStatusCode() < 500) {
            $this->storeCachedResponse($cacheKey, $response);
        }

        return $response;
    }

    private function getCachedResponse(string $cacheKey): ?ResponseInterface
    {
        if (isset(self::$inMemoryCache[$cacheKey])) {
            $data = self::$inMemoryCache[$cacheKey];
            return new Psr7Response($data['status'], $data['headers'], $data['body']);
        }

        if ($this->cache !== null && $this->cache->has($cacheKey)) {
            $data = json_decode((string)$this->cache->get($cacheKey), true);
            if ($data) {
                return new Psr7Response($data['status'], $data['headers'], $data['body']);
            }
        }

        return null;
    }

    private function storeCachedResponse(string $cacheKey, ResponseInterface $response): void
    {
        $data = [
            'status' => $response->getStatusCode(),
            'headers' => $response->getHeaders(),
            'body' => (string)$response->getBody(),
        ];

        self::$inMemoryCache[$cacheKey] = $data;

        if ($this->cache !== null) {
            $this->cache->set($cacheKey, json_encode($data), $this->ttl);
        }
    }
}
