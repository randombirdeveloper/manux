<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middlewares;

use App\Http\Middlewares\ApiDeprecationMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class ApiDeprecationMiddlewareTest extends TestCase
{
    public function testAttachesDeprecationHeadersToV1(): void
    {
        $middleware = new ApiDeprecationMiddleware();
        $request = new Psr7Request('GET', 'http://example.com/api/v1/threads');

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], json_encode(['data' => []]) ?: '');
            }
        };

        $response = $middleware->process($request, $handler);

        self::assertSame('v1', $response->getHeaderLine('X-API-Version'));
        self::assertTrue($response->hasHeader('Deprecation'));
        self::assertTrue($response->hasHeader('Sunset'));
        self::assertStringContainsString('successor-version', $response->getHeaderLine('Link'));
    }

    public function testAttachesDeprecationHeadersToV2(): void
    {
        $middleware = new ApiDeprecationMiddleware();
        $request = new Psr7Request('GET', 'http://example.com/api/v2/threads');

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], json_encode(['data' => []]) ?: '');
            }
        };

        $response = $middleware->process($request, $handler);

        self::assertSame('v2', $response->getHeaderLine('X-API-Version'));
        self::assertTrue($response->hasHeader('Deprecation'));
        self::assertTrue($response->hasHeader('Sunset'));
    }

    public function testDoesNotAttachDeprecationHeadersToV3(): void
    {
        $middleware = new ApiDeprecationMiddleware();
        $request = new Psr7Request('GET', 'http://example.com/api/v3/threads');

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], json_encode(['data' => []]) ?: '');
            }
        };

        $response = $middleware->process($request, $handler);

        self::assertSame('v3', $response->getHeaderLine('X-API-Version'));
        self::assertFalse($response->hasHeader('Deprecation'));
        self::assertFalse($response->hasHeader('Sunset'));
    }

    public function testIgnoresNonApiRoutes(): void
    {
        $middleware = new ApiDeprecationMiddleware();
        $request = new Psr7Request('GET', 'http://example.com/threads/show/123');

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'OK');
            }
        };

        $response = $middleware->process($request, $handler);

        self::assertFalse($response->hasHeader('X-API-Version'));
        self::assertFalse($response->hasHeader('Deprecation'));
    }
}
