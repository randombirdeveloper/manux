<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Application\Contracts\IdempotencyStoreInterface;
use App\Http\Psr7Response;
use App\Infrastructure\Services\DefaultIdempotencyStore;
use App\Tenancy\TenantContext;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\SimpleCache\CacheInterface;

class IdempotencyMiddleware implements MiddlewareInterface
{
    private IdempotencyStoreInterface $store;
    private int $ttl;

    public function __construct(
        CacheInterface|IdempotencyStoreInterface|null $storeOrCache = null,
        int $ttl = 86400
    ) {
        if ($storeOrCache instanceof IdempotencyStoreInterface) {
            $this->store = $storeOrCache;
        } elseif ($storeOrCache instanceof CacheInterface) {
            $this->store = new DefaultIdempotencyStore($storeOrCache);
        } else {
            $this->store = new DefaultIdempotencyStore();
        }

        $this->ttl = $ttl;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $method = strtoupper($request->getMethod());
        if (!in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            return $handler->handle($request);
        }

        $idempotencyKey = $request->getHeaderLine('Idempotency-Key');
        if ($idempotencyKey === '') {
            $idempotencyKey = $request->getHeaderLine('X-Idempotency-Key');
        }
        if ($idempotencyKey === '') {
            return $handler->handle($request);
        }

        $bodyContent = (string)$request->getBody();
        $fingerprint = hash('sha256', $bodyContent);

        $tenantId = (string)($request->getAttribute('tenant_id') ?: TenantContext::getTenantId() ?: 'default');
        $serverParams = $request->getServerParams();
        $remoteAddr = isset($serverParams['REMOTE_ADDR']) ? (string)$serverParams['REMOTE_ADDR'] : 'anonymous';
        $principalId = (string)($request->getAttribute('user_id') ?: $request->getAttribute('auth_user_id') ?: ($_SESSION['user_id'] ?? null) ?: $remoteAddr);
        $path = $request->getUri()->getPath();

        $scopeInput = implode(':', [$tenantId, $principalId, $method, $path, $idempotencyKey]);
        $cacheKey = 'idempotency:v2:' . hash('sha256', $scopeInput);

        $existing = $this->store->get($cacheKey);
        if ($existing !== null) {
            $existingFingerprint = (string)($existing['fingerprint'] ?? '');
            if ($existingFingerprint !== '' && !hash_equals($existingFingerprint, $fingerprint)) {
                return new Psr7Response(
                    409,
                    ['Content-Type' => 'application/problem+json'],
                    json_encode([
                        'type' => 'https://tools.ietf.org/html/rfc9457',
                        'title' => 'Conflict',
                        'status' => 409,
                        'detail' => 'idempotency_payload_conflict',
                    ], JSON_THROW_ON_ERROR)
                );
            }

            if (($existing['status'] ?? null) === 'completed' && is_array($existing['response'] ?? null)) {
                $respData = $existing['response'];
                $cachedResponse = new Psr7Response(
                    (int)($respData['status'] ?? 200),
                    (array)($respData['headers'] ?? []),
                    (string)($respData['body'] ?? '')
                );
                return $cachedResponse->withHeader('X-Cache-Hit', 'Idempotency');
            }
        }

        $this->store->reserve($cacheKey, $fingerprint, $this->ttl);

        $response = $handler->handle($request);

        if ($response->getStatusCode() < 500) {
            $headers = $response->getHeaders();
            unset($headers['Set-Cookie'], $headers['set-cookie']);
            $this->store->complete(
                $cacheKey,
                [
                    'status' => $response->getStatusCode(),
                    'headers' => $headers,
                    'body' => (string)$response->getBody(),
                ],
                $this->ttl
            );
        } else {
            $this->store->fail($cacheKey);
        }

        return $response;
    }
}
