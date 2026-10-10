<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Middlewares\HttpCacheMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class HttpCacheMiddlewareTest extends TestCase
{
    private function createHandler(ResponseInterface $response): RequestHandlerInterface
    {
        return new class ($response) implements RequestHandlerInterface {
            public function __construct(private readonly ResponseInterface $response)
            {
            }
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return $this->response;
            }
        };
    }

    public function testGetGeneratesEtagAndCacheControl(): void
    {
        $middleware = new HttpCacheMiddleware(120, 600);
        $request = new Psr7Request('GET', '/threads/1');
        $originalResponse = new Psr7Response(200, ['Content-Type' => 'text/html'], '<html><body>Content</body></html>');

        $response = $middleware->process($request, $this->createHandler($originalResponse));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue($response->hasHeader('ETag'));
        $this->assertSame('"'. md5('<html><body>Content</body></html>') . '"', $response->getHeaderLine('ETag'));
        $this->assertStringContainsString('public, max-age=120', $response->getHeaderLine('Cache-Control'));
        $this->assertStringContainsString('stale-while-revalidate=600', $response->getHeaderLine('Cache-Control'));
        $this->assertTrue($response->hasHeader('Vary'));
    }

    public function testMatchingIfNoneMatchReturns304(): void
    {
        $content = '<html><body>Fresh Content</body></html>';
        $etag = '"' . md5($content) . '"';

        $middleware = new HttpCacheMiddleware(60, 300);
        $request = new Psr7Request('GET', '/threads/1', ['If-None-Match' => $etag]);
        $originalResponse = new Psr7Response(200, ['Content-Type' => 'text/html'], $content);

        $response = $middleware->process($request, $this->createHandler($originalResponse));

        $this->assertSame(304, $response->getStatusCode());
        $this->assertSame('', (string)$response->getBody());
        $this->assertSame($etag, $response->getHeaderLine('ETag'));
    }

    public function testNonMatchingIfNoneMatchReturns200(): void
    {
        $content = '<html><body>Content</body></html>';
        $middleware = new HttpCacheMiddleware();
        $request = new Psr7Request('GET', '/threads/1', ['If-None-Match' => '"outdated-etag"']);
        $originalResponse = new Psr7Response(200, ['Content-Type' => 'text/html'], $content);

        $response = $middleware->process($request, $this->createHandler($originalResponse));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame($content, (string)$response->getBody());
    }

    public function testPostRequestsBypassCacheControl(): void
    {
        $middleware = new HttpCacheMiddleware();
        $request = new Psr7Request('POST', route_path('threads.store'));
        $originalResponse = new Psr7Response(200, [], 'created');

        $response = $middleware->process($request, $this->createHandler($originalResponse));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertFalse($response->hasHeader('ETag'));
    }

    public function testAuthenticatedUserGetsPrivateNoCache(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['user_id'] = 42;

        try {
            $middleware = new HttpCacheMiddleware();
            $request = new Psr7Request('GET', '/profile');
            $originalResponse = new Psr7Response(200, [], 'profile data');

            $response = $middleware->process($request, $this->createHandler($originalResponse));

            $this->assertSame(200, $response->getStatusCode());
            $this->assertFalse($response->hasHeader('ETag'));
            $this->assertStringContainsString('private, no-cache', $response->getHeaderLine('Cache-Control'));
        } finally {
            unset($_SESSION['user_id']);
        }
    }

    public function testRequestAttributeAuthGetsPrivateNoStore(): void
    {
        $middleware = new HttpCacheMiddleware();
        $request = (new Psr7Request('GET', '/topics'))->withAttribute('auth_user_id', 99);
        $originalResponse = new Psr7Response(200, [], 'dashboard data');

        $response = $middleware->process($request, $this->createHandler($originalResponse));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringContainsString('private, no-cache, no-store', $response->getHeaderLine('Cache-Control'));
    }

    public function testVaryHeaderIncludesHxRequestAndCookie(): void
    {
        $middleware = new HttpCacheMiddleware();
        $request = new Psr7Request('GET', '/threads/1');
        $originalResponse = new Psr7Response(200, [], 'public html');

        $response = $middleware->process($request, $this->createHandler($originalResponse));

        $this->assertTrue($response->hasHeader('Vary'));
        $vary = $response->getHeaderLine('Vary');
        $this->assertStringContainsString('HX-Request', $vary);
        $this->assertStringContainsString('Cookie', $vary);
    }

    public function testAdminAndMessagesRoutesGetPrivateNoStore(): void
    {
        $middleware = new HttpCacheMiddleware();

        $adminReq = new Psr7Request('GET', '/admin/dashboard');
        $adminRes = $middleware->process($adminReq, $this->createHandler(new Psr7Response(200, [], 'admin panel')));
        $this->assertStringContainsString('private, no-cache, no-store', $adminRes->getHeaderLine('Cache-Control'));

        $msgReq = new Psr7Request('GET', '/messages/inbox');
        $msgRes = $middleware->process($msgReq, $this->createHandler(new Psr7Response(200, [], 'dm list')));
        $this->assertStringContainsString('private, no-cache, no-store', $msgRes->getHeaderLine('Cache-Control'));
    }

    public function testAnonymousVaryExcludesAuthorization(): void
    {
        $middleware = new HttpCacheMiddleware();
        $request = new Psr7Request('GET', '/threads/1');
        $originalResponse = new Psr7Response(200, [], 'thread content');

        $response = $middleware->process($request, $this->createHandler($originalResponse));

        $this->assertTrue($response->hasHeader('Vary'));
        $vary = $response->getHeaderLine('Vary');
        $this->assertStringNotContainsString('Authorization', $vary);
        $this->assertStringContainsString('HX-Request', $vary);
        $this->assertStringContainsString('Cookie', $vary);
    }

    public function testAuthenticatedVaryIncludesAuthorization(): void
    {
        $middleware = new HttpCacheMiddleware();
        $request = (new Psr7Request('GET', '/threads/1'))->withAttribute('user_id', 15);
        $originalResponse = new Psr7Response(200, [], 'thread content');

        $response = $middleware->process($request, $this->createHandler($originalResponse));

        $this->assertTrue($response->hasHeader('Vary'));
        $vary = $response->getHeaderLine('Vary');
        $this->assertStringContainsString('Authorization', $vary);
        $this->assertStringContainsString('HX-Request', $vary);
        $this->assertStringContainsString('Cookie', $vary);
    }

    public function testBearerTokenAuthHeaderGetsPrivateNoStoreWithAuthVary(): void
    {
        $middleware = new HttpCacheMiddleware();
        $request = new Psr7Request('GET', '/threads/1', ['Authorization' => 'Bearer token_abc123']);
        $originalResponse = new Psr7Response(200, [], 'thread content');

        $response = $middleware->process($request, $this->createHandler($originalResponse));

        $this->assertStringContainsString('private', $response->getHeaderLine('Cache-Control'));
        $this->assertStringContainsString('Authorization', $response->getHeaderLine('Vary'));
    }

    public function testWeakEtagAndCommaSeparatedIfNoneMatch(): void
    {
        $content = '<html><body>Content for Weak Etag</body></html>';
        $etag = '"' . md5($content) . '"';

        $middleware = new HttpCacheMiddleware(60, 300);
        $request = new Psr7Request('GET', '/threads/1', ['If-None-Match' => 'W/"other", W/' . $etag]);
        $originalResponse = new Psr7Response(200, ['Content-Type' => 'text/html'], $content);

        $response = $middleware->process($request, $this->createHandler($originalResponse));

        $this->assertSame(304, $response->getStatusCode());
        $this->assertSame('', (string)$response->getBody());
    }

    public function testWildcardIfNoneMatch(): void
    {
        $content = '<html><body>Wildcard Content</body></html>';

        $middleware = new HttpCacheMiddleware(60, 300);
        $request = new Psr7Request('GET', '/threads/1', ['If-None-Match' => '*']);
        $originalResponse = new Psr7Response(200, ['Content-Type' => 'text/html'], $content);

        $response = $middleware->process($request, $this->createHandler($originalResponse));

        $this->assertSame(304, $response->getStatusCode());
    }

    public function testPartialNonMatchingIfNoneMatchDoesNotReturn304(): void
    {
        $content = '<html><body>Fresh Unique Content</body></html>';
        $etag = md5($content);

        $middleware = new HttpCacheMiddleware(60, 300);
        $request = new Psr7Request('GET', '/threads/1', ['If-None-Match' => '"' . substr($etag, 0, 8) . '"']);
        $originalResponse = new Psr7Response(200, ['Content-Type' => 'text/html'], $content);

        $response = $middleware->process($request, $this->createHandler($originalResponse));

        $this->assertSame(200, $response->getStatusCode());
    }
}
