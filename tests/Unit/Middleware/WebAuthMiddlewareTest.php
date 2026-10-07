<?php

declare(strict_types=1);

namespace Tests\Unit\Middleware;

use App\Http\Middlewares\WebAuthMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class WebAuthMiddlewareTest extends TestCase
{
    private WebAuthMiddleware $middleware;

    protected function setUp(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        unset($_SESSION['user_id']);
        $this->middleware = new WebAuthMiddleware(new \Tests\Support\FakeAuthorization(true));
    }

    protected function tearDown(): void
    {
        unset($_SESSION['user_id']);
    }

    public function testUnauthenticatedUserRedirectedToLogin(): void
    {
        $request = new Psr7Request('GET', route_path('threads.create'));
        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'OK');
            }
        };

        $response = $this->middleware->process($request, $handler);

        $this->assertSame(302, $response->getStatusCode());
        $location = $response->getHeaderLine('Location');
        $this->assertStringContainsString(route_path('login.post'), $location);
        $this->assertStringContainsString('return_to', $location);
    }

    public function testAuthenticatedUserPassesThrough(): void
    {
        $_SESSION['user_id'] = 42;

        $request = new Psr7Request('GET', route_path('threads.create'));
        $capturedUserId = null;

        $handler = new class ($capturedUserId) implements RequestHandlerInterface {
            public function __construct(private mixed &$userId)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->userId = $request->getAttribute('auth_user_id');
                return new Psr7Response(200, [], 'Passed');
            }
        };

        $response = $this->middleware->process($request, $handler);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(42, $capturedUserId);
    }

    public function testHtmxRequestReceivesHxRedirect(): void
    {
        $request = (new Psr7Request('GET', route_path('threads.create')))
            ->withHeader('HX-Request', 'true');

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'OK');
            }
        };

        $response = $this->middleware->process($request, $handler);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue($response->hasHeader('HX-Redirect'));
        $this->assertStringContainsString(route_path('login.post'), $response->getHeaderLine('HX-Redirect'));
    }

    public function testJsonRequestReceivesUnauthorizedResponse(): void
    {
        $request = (new Psr7Request('GET', route_path('threads.create')))
            ->withHeader('Accept', 'application/json');

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'OK');
            }
        };

        $response = $this->middleware->process($request, $handler);

        $this->assertSame(401, $response->getStatusCode());
    }
}
