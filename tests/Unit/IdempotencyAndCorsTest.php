<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Http\Middlewares\CorsMiddleware;
use App\Http\Middlewares\IdempotencyMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;

class IncrementalCounterHandler implements RequestHandlerInterface
{
    private int $count = 0;

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $this->count++;
        $response = new Psr7Response(200, ['Content-Type' => 'application/json']);
        $response->getBody()->write(json_encode(['count' => $this->count]));
        return $response;
    }
}

class IdempotencyAndCorsTest extends TestCase
{
    public function testIdempotencyMiddlewareCachesResponse(): void
    {
        $middleware = new IdempotencyMiddleware();
        $handler = new IncrementalCounterHandler();

        $key = 'unique-tx-key-12345';
        $request1 = (new Psr7Request('POST', '/api/v1/payments'))->withHeader('Idempotency-Key', $key);
        $response1 = $middleware->process($request1, $handler);

        $request2 = (new Psr7Request('POST', '/api/v1/payments'))->withHeader('Idempotency-Key', $key);
        $response2 = $middleware->process($request2, $handler);

        $this->assertTrue((string)$response1->getBody() === (string)$response2->getBody(), 'Idempotency responses should be identical');
        $this->assertTrue($response2->getHeaderLine('X-Cache-Hit') === 'Idempotency', 'Second request should carry X-Cache-Hit header');
    }

    public function testCorsMiddlewareHeaders(): void
    {
        $cors = new CorsMiddleware();
        $request = new Psr7Request('OPTIONS', route_path('api.v1.post.threads'));

        $dummyHandler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $r): ResponseInterface
            {
                return new Psr7Response();
            }
        };

        $response = $cors->process($request, $dummyHandler);

        $this->assertTrue($response->getStatusCode() === 204, 'Preflight OPTIONS request should return 204');
        $this->assertTrue(str_contains($response->getHeaderLine('Access-Control-Allow-Headers'), 'Idempotency-Key'), 'Cors headers should include Idempotency-Key');
    }

    public function testCorsMiddlewareSupportsCredentialsWithOriginReflection(): void
    {
        \App\Core\Config::set('cors.allowed_origins', ['https://frontend.example.com']);
        \App\Core\Config::set('cors.supports_credentials', true);
        $cors = new CorsMiddleware();
        $request = (new Psr7Request('GET', '/api/v1/threads'))->withHeader('Origin', 'https://frontend.example.com');

        $dummyHandler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $r): ResponseInterface
            {
                return new Psr7Response(200, [], 'ok');
            }
        };

        $response = $cors->process($request, $dummyHandler);

        $this->assertSame('https://frontend.example.com', $response->getHeaderLine('Access-Control-Allow-Origin'));
        $this->assertSame('true', $response->getHeaderLine('Access-Control-Allow-Credentials'));
        $this->assertSame('Origin', $response->getHeaderLine('Vary'));
    }
}
