<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Middlewares\HttpPreloadMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\View\ThemeManager;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class HttpPreloadMiddlewareTest extends TestCase
{
    private function createHandler(int $status, array $headers, string $body): RequestHandlerInterface
    {
        return new class ($status, $headers, $body) implements RequestHandlerInterface {
            public function __construct(
                private readonly int $status,
                private readonly array $headers,
                private readonly string $body
            ) {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response($this->status, $this->headers, $this->body);
            }
        };
    }

    public function testAttachesPreloadHeadersToHtmlGetRequest(): void
    {
        $themeManager = $this->createMock(ThemeManager::class);
        $themeManager->method('themeAsset')
            ->willReturnMap([
                ['assets/css/style.css', false, '/build/assets/style-123.css'],
                ['assets/js/core/app.js', false, '/build/assets/main-456.js'],
            ]);

        $middleware = new HttpPreloadMiddleware($themeManager);
        $request = new Psr7Request('GET', '/threads/1');
        $handler = $this->createHandler(200, ['Content-Type' => 'text/html; charset=UTF-8'], '<html></html>');

        $response = $middleware->process($request, $handler);

        self::assertTrue($response->hasHeader('Link'));
        $link = $response->getHeaderLine('Link');
        self::assertStringContainsString('</build/assets/style-123.css>; rel=preload; as=style', $link);
        self::assertStringContainsString('</build/assets/main-456.js>; rel=preload; as=script', $link);
    }

    public function testDoesNotAttachPreloadForPostRequests(): void
    {
        $themeManager = $this->createMock(ThemeManager::class);
        $middleware = new HttpPreloadMiddleware($themeManager);
        $request = new Psr7Request('POST', '/threads/1');
        $handler = $this->createHandler(200, ['Content-Type' => 'text/html'], '<html></html>');

        $response = $middleware->process($request, $handler);

        self::assertFalse($response->hasHeader('Link'));
    }

    public function testDoesNotAttachPreloadForJsonResponses(): void
    {
        $themeManager = $this->createMock(ThemeManager::class);
        $middleware = new HttpPreloadMiddleware($themeManager);
        $request = new Psr7Request('GET', route_path('api.v1.post.threads'));
        $handler = $this->createHandler(200, ['Content-Type' => 'application/json'], '{}');

        $response = $middleware->process($request, $handler);

        self::assertFalse($response->hasHeader('Link'));
    }

    public function testAppendsToExistingLinkHeaderAndIncludesCustomPreloads(): void
    {
        $themeManager = $this->createMock(ThemeManager::class);
        $themeManager->method('themeAsset')->willReturn('/asset.js');

        $custom = [
            ['url' => '/fonts/inter.woff2', 'as' => 'font'],
        ];

        $middleware = new HttpPreloadMiddleware($themeManager, $custom);
        $request = new Psr7Request('GET', '/');
        $handler = $this->createHandler(200, [
            'Content-Type' => 'text/html',
            'Link' => '<https://api.example.com>; rel=preconnect',
        ], '<html></html>');

        $response = $middleware->process($request, $handler);

        $link = $response->getHeaderLine('Link');
        self::assertStringContainsString('<https://api.example.com>; rel=preconnect', $link);
        self::assertStringContainsString('</fonts/inter.woff2>; rel=preload; as=font', $link);
    }

    public function testInvokesEarlyHintsEmitterOnGetRequest(): void
    {
        $themeManager = $this->createMock(ThemeManager::class);
        $themeManager->method('themeAsset')->willReturn('/app.js');

        $emittedLinks = [];
        $emitter = function (array $links) use (&$emittedLinks): void {
            $emittedLinks = $links;
        };

        $middleware = new HttpPreloadMiddleware($themeManager, [], $emitter);
        $request = new Psr7Request('GET', '/topics');
        $handler = $this->createHandler(200, ['Content-Type' => 'text/html'], '<html></html>');

        $middleware->process($request, $handler);

        self::assertNotEmpty($emittedLinks);
        self::assertStringContainsString('</app.js>; rel=preload; as=style', implode(', ', $emittedLinks));
    }
}
