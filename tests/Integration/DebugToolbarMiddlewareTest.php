<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\QueryProfiler;
use App\Http\Middlewares\DebugToolbarMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class DebugToolbarMiddlewareTest extends TestCase
{
    private QueryProfiler $profiler;
    private ?string $originalEnv;
    private ?string $originalDebug;

    protected function setUp(): void
    {
        $this->profiler = new QueryProfiler();
        $this->profiler->reset();
        $this->originalEnv = $_ENV['APP_ENV'] ?? null;
        $this->originalDebug = $_ENV['APP_DEBUG'] ?? null;
    }

    protected function tearDown(): void
    {
        if ($this->originalEnv !== null) {
            $_ENV['APP_ENV'] = $this->originalEnv;
        } else {
            unset($_ENV['APP_ENV']);
        }

        if ($this->originalDebug !== null) {
            $_ENV['APP_DEBUG'] = $this->originalDebug;
        } else {
            unset($_ENV['APP_DEBUG']);
        }
    }

    public function testMiddlewareBypassesWhenDebugDisabled(): void
    {
        $middleware = new DebugToolbarMiddleware($this->profiler, false);
        $request = new Psr7Request('GET', '/topics');

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $response = new Psr7Response(200, ['Content-Type' => 'text/html']);
                $response->getBody()->write('<html><body><h1>Topics</h1></body></html>');
                return $response;
            }
        };

        $response = $middleware->process($request, $handler);
        $body = (string)$response->getBody();

        self::assertStringNotContainsString('manux-debug-toolbar', $body);
    }

    public function testMiddlewareBypassesForApiRequests(): void
    {
        $middleware = new DebugToolbarMiddleware($this->profiler, true);
        $request = new Psr7Request('GET', route_path('api.v1.post.threads'));

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $response = new Psr7Response(200, ['Content-Type' => 'application/json']);
                $response->getBody()->write('{"data":[]}');
                return $response;
            }
        };

        $response = $middleware->process($request, $handler);
        $body = (string)$response->getBody();

        self::assertStringNotContainsString('manux-debug-toolbar', $body);
        self::assertSame('{"data":[]}', $body);
    }

    public function testMiddlewareInjectsToolbarIntoHtmlResponse(): void
    {
        $middleware = new DebugToolbarMiddleware($this->profiler, true);
        $request = new Psr7Request('GET', '/forum');

        $this->profiler->record('SELECT * FROM forums', 12.5);

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $response = new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8']);
                $response->getBody()->write('<!DOCTYPE html><html><body><main>Forum</main></body></html>');
                return $response;
            }
        };

        $response = $middleware->process($request, $handler);
        $body = (string)$response->getBody();

        self::assertStringContainsString('id="manux-debug-toolbar"', $body);
        self::assertStringContainsString('data-debug-toolbar="true"', $body);
        self::assertStringContainsString('id="debug-toolbar-trigger"', $body);
        self::assertStringContainsString('id="debug-toolbar-panel"', $body);
        self::assertStringContainsString('GET /forum', $body);
        self::assertTrue($response->hasHeader('X-Debug-Toolbar'));
        self::assertStringContainsString('private, no-cache, no-store', $response->getHeaderLine('Cache-Control'));
    }

    public function testMiddlewareDoesNotInjectIntoFragmentsWithoutClosingBodyTag(): void
    {
        $middleware = new DebugToolbarMiddleware($this->profiler, true);
        $request = new Psr7Request('GET', '/threads/preview');

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $response = new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8']);
                $response->getBody()->write('<div class="htmx-fragment"><p>Partial Fragment</p></div>');
                return $response;
            }
        };

        $response = $middleware->process($request, $handler);
        $body = (string)$response->getBody();

        self::assertStringNotContainsString('id="manux-debug-toolbar"', $body);
        self::assertSame('<div class="htmx-fragment"><p>Partial Fragment</p></div>', $body);
        self::assertTrue($response->hasHeader('X-Debug-Toolbar'));
        self::assertStringContainsString('no-store', $response->getHeaderLine('Cache-Control'));
    }

    public function testMiddlewareProvidesXDebugToolbarJsonHeader(): void
    {
        $middleware = new DebugToolbarMiddleware($this->profiler, true);
        $request = new Psr7Request('GET', '/topics?page=2&sort=desc');

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $response = new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8']);
                $response->getBody()->write('<html><body>Topics</body></html>');
                return $response;
            }
        };

        $response = $middleware->process($request, $handler);
        $header = $response->getHeaderLine('X-Debug-Toolbar');
        self::assertNotEmpty($header);

        $data = json_decode($header, true);
        self::assertIsArray($data);
        self::assertArrayHasKey('duration', $data);
        self::assertArrayHasKey('peak_memory', $data);
        self::assertArrayHasKey('query_count', $data);
        self::assertArrayHasKey('query_duration', $data);
        self::assertArrayHasKey('slow_query_count', $data);
        self::assertArrayHasKey('n_plus_one_count', $data);
        self::assertSame('GET', $data['method']);
        self::assertSame('/topics', $data['path']);
        self::assertFalse($data['is_poll']);
    }

    public function testEnvironmentAndDebugConfigurationGate(): void
    {
        $middleware = new DebugToolbarMiddleware($this->profiler);

        $_ENV['APP_ENV'] = 'production';
        $_ENV['APP_DEBUG'] = 'true';
        self::assertFalse($middleware->isEnabled());

        $_ENV['APP_ENV'] = 'staging';
        $_ENV['APP_DEBUG'] = 'true';
        self::assertFalse($middleware->isEnabled());

        $_ENV['APP_ENV'] = 'development';
        $_ENV['APP_DEBUG'] = 'false';
        self::assertFalse($middleware->isEnabled());

        $_ENV['APP_ENV'] = 'local';
        $_ENV['APP_DEBUG'] = 'true';
        self::assertTrue($middleware->isEnabled());

        $_ENV['APP_ENV'] = 'testing';
        $_ENV['APP_DEBUG'] = 'true';
        self::assertTrue($middleware->isEnabled());
    }

    public function testRequestAttributeAndProfilerResetPerRequest(): void
    {
        $middleware = new DebugToolbarMiddleware($this->profiler, true);
        $request = new Psr7Request('GET', route_path('feed.index'));

        $this->profiler->record('SELECT 1 FROM previous_worker_request', 5.0);
        self::assertSame(1, $this->profiler->getQueryCount());

        $handler = new class () implements RequestHandlerInterface {
            public ?bool $hasActiveAttribute = null;
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->hasActiveAttribute = $request->getAttribute('debug_toolbar_active', false);
                $response = new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8']);
                $response->getBody()->write('<html><body>Feed</body></html>');
                return $response;
            }
        };

        $response = $middleware->process($request, $handler);

        self::assertTrue($handler->hasActiveAttribute);
        self::assertSame(0, $this->profiler->getQueryCount());
    }
}
