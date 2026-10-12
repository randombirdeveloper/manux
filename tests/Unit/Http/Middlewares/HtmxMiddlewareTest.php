<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middlewares;

use App\Http\Middlewares\HtmxMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class HtmxMiddlewareTest extends TestCase
{
    private HtmxMiddleware $middleware;

    protected function setUp(): void
    {
        $this->middleware = new HtmxMiddleware();
    }

    public function testNonHtmxRequestPassesThroughWithoutPushUrlHeader(): void
    {
        $request = new Psr7Request('GET', route_path('threads.index'));

        $handler = new class () implements RequestHandlerInterface {
            public ?bool $capturedIsHtmx = null;
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->capturedIsHtmx = $request->getAttribute('is_htmx');
                return new Psr7Response(200, ['X-Custom' => 'preserved'], 'content');
            }
        };

        $response = $this->middleware->process($request, $handler);

        self::assertFalse($handler->capturedIsHtmx);
        self::assertFalse($response->hasHeader('HX-Push-Url'));
        self::assertSame('preserved', $response->getHeaderLine('X-Custom'));
        self::assertSame(200, $response->getStatusCode());
    }

    public function testHtmxRequestCaseInsensitiveSetsAttributeAndPushUrlHeader(): void
    {
        $headers = ['hx-request' => 'true'];
        $request = (new Psr7Request('GET', route_path('threads.index'), $headers))
            ->withAttribute('htmx_push_url', route_path('threads.index') . '?page=2');

        $handler = new class () implements RequestHandlerInterface {
            public ?bool $capturedIsHtmx = null;
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->capturedIsHtmx = $request->getAttribute('is_htmx');
                return new Psr7Response(200, [], 'partial_html');
            }
        };

        $response = $this->middleware->process($request, $handler);

        self::assertTrue($handler->capturedIsHtmx);
        self::assertTrue($response->hasHeader('HX-Push-Url'));
        self::assertSame(route_path('threads.index') . '?page=2', $response->getHeaderLine('HX-Push-Url'));
    }

    public function testEmptyPushUrlDoesNotAddHeader(): void
    {
        $headers = ['HX-Request' => 'true'];
        $request = (new Psr7Request('GET', route_path('threads.index'), $headers))
            ->withAttribute('htmx_push_url', '');

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'partial_html');
            }
        };

        $response = $this->middleware->process($request, $handler);

        self::assertFalse($response->hasHeader('HX-Push-Url'));
    }

    public function testPushUrlIgnoredWhenNotHtmxRequest(): void
    {
        $request = (new Psr7Request('GET', route_path('threads.index')))
            ->withAttribute('htmx_push_url', route_path('threads.index') . '?page=3');

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'full_html');
            }
        };

        $response = $this->middleware->process($request, $handler);

        self::assertFalse($response->hasHeader('HX-Push-Url'));
    }

    public function testHtmxBoostedRequestSetsIsBoostedAttribute(): void
    {
        $headers = [
            'HX-Request' => 'true',
            'HX-Boosted' => 'true',
        ];
        $request = new Psr7Request('GET', route_path('leaderboard.index'), $headers);

        $handler = new class () implements RequestHandlerInterface {
            public ?bool $capturedIsHtmx = null;
            public ?bool $capturedIsBoosted = null;
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->capturedIsHtmx = $request->getAttribute('is_htmx');
                $this->capturedIsBoosted = $request->getAttribute('is_boosted');
                return new Psr7Response(200, [], 'full_html');
            }
        };

        $response = $this->middleware->process($request, $handler);

        self::assertTrue($handler->capturedIsHtmx);
        self::assertTrue($handler->capturedIsBoosted);
        self::assertSame(200, $response->getStatusCode());
    }

    public function testHtmxRequestAddsLayoutVersionHeader(): void
    {
        $mockResolver = $this->createMock(\App\Services\ThemeResolutionService::class);
        $context = new \App\Domain\ValueObjects\ForumLayoutContext('tenant_1', 'default', \App\Domain\ValueObjects\ForumLayoutMode::Sidebar, 3);
        $mockResolver->method('resolveLayoutContext')->willReturn($context);

        $middleware = new HtmxMiddleware($mockResolver);
        $headers = ['HX-Request' => 'true'];
        $request = (new Psr7Request('GET', '/topics', $headers))
            ->withAttribute('tenant_id', 'tenant_1');

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'partial_html');
            }
        };

        $response = $middleware->process($request, $handler);
        self::assertTrue($response->hasHeader('X-Layout-Version'));
        self::assertSame('3', $response->getHeaderLine('X-Layout-Version'));
    }

    public function testHtmxHistoryRestoreRequestSetsIsBoostedAndPageKind(): void
    {
        $headers = [
            'HX-Request' => 'true',
            'HX-History-Restore-Request' => 'true',
        ];
        $request = new Psr7Request('GET', '/categories', $headers);

        $handler = new class () implements RequestHandlerInterface {
            public ?bool $capturedIsHtmx = null;
            public ?bool $capturedIsBoosted = null;
            public ?bool $capturedIsHistoryRestore = null;
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->capturedIsHtmx = $request->getAttribute('is_htmx');
                $this->capturedIsBoosted = $request->getAttribute('is_boosted');
                $this->capturedIsHistoryRestore = $request->getAttribute('is_history_restore');
                return new Psr7Response(200, [], 'full_html');
            }
        };

        $response = $this->middleware->process($request, $handler);

        self::assertTrue($handler->capturedIsHtmx);
        self::assertTrue($handler->capturedIsBoosted);
        self::assertTrue($handler->capturedIsHistoryRestore);
        self::assertSame('page', $response->getHeaderLine('X-View-Kind'));
    }
}
