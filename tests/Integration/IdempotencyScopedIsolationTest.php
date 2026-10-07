<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Cache\ArrayCache;
use App\Http\Middlewares\IdempotencyMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Infrastructure\Services\DefaultIdempotencyStore;
use App\Tenancy\TenantContext;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class IdempotencyScopedIsolationTest extends TestCase
{
    protected function tearDown(): void
    {
        TenantContext::reset();
        parent::tearDown();
    }

    public function testDifferentTenantsGetDifferentCachedResponses(): void
    {
        $store = new DefaultIdempotencyStore(new ArrayCache());
        $middleware = new IdempotencyMiddleware($store);

        $handler = new class () implements RequestHandlerInterface {
            private int $invocations = 0;

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->invocations++;
                $tenant = (string)$request->getAttribute('tenant_id');
                $response = new Psr7Response(200, ['Content-Type' => 'application/json']);
                $response->getBody()->write(json_encode([
                    'tenant' => $tenant,
                    'invocations' => $this->invocations,
                ]));
                return $response;
            }
        };

        $key = 'shared-idempotency-key';

        $reqTenant1 = (new Psr7Request('POST', '/api/v1/orders', ['Idempotency-Key' => $key]))
            ->withAttribute('tenant_id', 'tenant_alpha');
        $resp1 = $middleware->process($reqTenant1, $handler);

        $reqTenant2 = (new Psr7Request('POST', '/api/v1/orders', ['Idempotency-Key' => $key]))
            ->withAttribute('tenant_id', 'tenant_beta');
        $resp2 = $middleware->process($reqTenant2, $handler);

        $data1 = json_decode((string)$resp1->getBody(), true);
        $data2 = json_decode((string)$resp2->getBody(), true);

        self::assertSame('tenant_alpha', $data1['tenant']);
        self::assertSame('tenant_beta', $data2['tenant']);
        self::assertSame(1, $data1['invocations']);
        self::assertSame(2, $data2['invocations']);
    }

    public function testPayloadMismatchReturns409Conflict(): void
    {
        $store = new DefaultIdempotencyStore(new ArrayCache());
        $middleware = new IdempotencyMiddleware($store);

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $response = new Psr7Response(200, ['Content-Type' => 'application/json']);
                $response->getBody()->write(json_encode(['success' => true]));
                return $response;
            }
        };

        $key = 'tx-order-conflict-test';

        $body1 = (string)json_encode(['item' => 'keyboard']);
        $req1 = (new Psr7Request('POST', '/api/v1/orders', ['Idempotency-Key' => $key], $body1))
            ->withAttribute('tenant_id', 'default');
        $resp1 = $middleware->process($req1, $handler);
        self::assertSame(200, $resp1->getStatusCode());

        $body2 = (string)json_encode(['item' => 'mouse']);
        $req2 = (new Psr7Request('POST', '/api/v1/orders', ['Idempotency-Key' => $key], $body2))
            ->withAttribute('tenant_id', 'default');
        $resp2 = $middleware->process($req2, $handler);

        self::assertSame(409, $resp2->getStatusCode());
    }
}
