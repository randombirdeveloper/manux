<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Psr7Request;
use App\Http\Router;
use PHPUnit\Framework\TestCase;

final class RouterOptimizationTest extends TestCase
{
    public function testStaticRouteMatchesWithoutRegex(): void
    {
        $router = new Router();
        $router->get('/health', static fn (): array => ['status' => 'healthy']);

        $response = $router->handle(new Psr7Request('GET', '/health'));
        $payload = json_decode((string)$response->getBody(), true);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['status' => 'healthy'], $payload);
    }

    public function testDynamicRouteWithPrecompiledRegexMatches(): void
    {
        $router = new Router();
        $router->get('/users/{username}', static fn (Psr7Request $request, string $username): array => ['user' => $username]);

        $response = $router->handle(new Psr7Request('GET', '/users/alice'));
        $payload = json_decode((string)$response->getBody(), true);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('alice', $payload['user']);
    }

    public function testStaticRouteTakesPrecedenceOverDynamicPattern(): void
    {
        $router = new Router();
        $router->get('/users/settings', static fn (): array => ['page' => 'static_settings']);
        $router->get('/users/{username}', static fn (Psr7Request $request, string $username): array => ['user' => $username]);

        $response = $router->handle(new Psr7Request('GET', '/users/settings'));
        $payload = json_decode((string)$response->getBody(), true);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('static_settings', $payload['page']);
    }

    public function testStaticRouteMethodNotAllowedReturns405(): void
    {
        $router = new Router();
        $router->get('/status', static fn (): array => ['ok' => true]);

        $response = $router->handle(new Psr7Request('DELETE', '/status'));

        self::assertSame(405, $response->getStatusCode());
        self::assertSame('GET', $response->getHeaderLine('Allow'));
    }

    public function testHandlerReflectionCachePopulatesAndCanBeCleared(): void
    {
        Router::clearReflectionCache();
        self::assertSame(0, Router::getReflectionCacheSize());

        $router = new Router();
        $target = new class () {
            public function ping(Psr7Request $request): array
            {
                return ['pong' => true];
            }
        };

        $router->get('/ping', [$target, 'ping']);
        $res1 = $router->handle(new Psr7Request('GET', '/ping'));
        self::assertSame(200, $res1->getStatusCode());
        self::assertSame(1, Router::getReflectionCacheSize());

        $res2 = $router->handle(new Psr7Request('GET', '/ping'));
        self::assertSame(200, $res2->getStatusCode());
        self::assertSame(1, Router::getReflectionCacheSize());

        Router::clearReflectionCache();
        self::assertSame(0, Router::getReflectionCacheSize());
    }

    public function testPipelineConditionalWhenMiddleware(): void
    {
        $pipeline = new \App\Http\Pipeline();
        $holder = new \stdClass();
        $holder->log = [];

        $mwTrue = new class ($holder) implements \Psr\Http\Server\MiddlewareInterface {
            public function __construct(private \stdClass $store)
            {
            }
            public function process(\Psr\Http\Message\ServerRequestInterface $request, \Psr\Http\Server\RequestHandlerInterface $handler): \Psr\Http\Message\ResponseInterface
            {
                $this->store->log[] = 'true_ran';
                return $handler->handle($request);
            }
        };

        $mwFalse = new class ($holder) implements \Psr\Http\Server\MiddlewareInterface {
            public function __construct(private \stdClass $store)
            {
            }
            public function process(\Psr\Http\Message\ServerRequestInterface $request, \Psr\Http\Server\RequestHandlerInterface $handler): \Psr\Http\Message\ResponseInterface
            {
                $this->store->log[] = 'false_ran';
                return $handler->handle($request);
            }
        };

        $pipeline->when(true, $mwTrue);
        $pipeline->when(false, $mwFalse);
        $pipeline->setFallbackHandler(new class () implements \Psr\Http\Server\RequestHandlerInterface {
            public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
            {
                return new \App\Http\Psr7Response(200, [], 'ok');
            }
        });

        $res = $pipeline->handle(new Psr7Request('GET', '/test'));
        self::assertSame(200, $res->getStatusCode());
        self::assertSame(['true_ran'], $holder->log);
    }

    public function testPipelinePrecompiledChainAndProfiling(): void
    {
        \App\Http\Pipeline::resetProfiledTimings();
        \App\Http\Pipeline::enableProfiling(true);

        $pipeline = new \App\Http\Pipeline();
        $mw = new class () implements \Psr\Http\Server\MiddlewareInterface {
            public function process(\Psr\Http\Message\ServerRequestInterface $request, \Psr\Http\Server\RequestHandlerInterface $handler): \Psr\Http\Message\ResponseInterface
            {
                return $handler->handle($request)->withHeader('X-Custom', 'Profiled');
            }
        };

        $pipeline->pipe($mw);
        $pipeline->setFallbackHandler(new class () implements \Psr\Http\Server\RequestHandlerInterface {
            public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
            {
                return new \App\Http\Psr7Response(200, [], 'fallback_result');
            }
        });

        $res = $pipeline->handle(new Psr7Request('GET', '/chain'));
        self::assertSame(200, $res->getStatusCode());
        self::assertSame('Profiled', $res->getHeaderLine('X-Custom'));

        $timings = \App\Http\Pipeline::getProfiledTimings();
        self::assertCount(1, $timings);
        self::assertArrayHasKey('duration_ms', $timings[0]);

        \App\Http\Pipeline::enableProfiling(false);
        \App\Http\Pipeline::resetProfiledTimings();
    }
}
