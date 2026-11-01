<?php

declare(strict_types=1);

namespace Tests\Unit\Middleware;

use App\Auth\GuestIdentityService;
use App\Auth\RbacEngine;
use App\Http\Middlewares\GuestIdentityMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class GuestIdentityMiddlewareTest extends TestCase
{
    private function createRbac(bool $guestAllowed): RbacEngine
    {
        return new class ($guestAllowed) extends RbacEngine {
            public function __construct(private readonly bool $guestAllowed)
            {
                parent::__construct();
            }

            public function guestHasPermission(\Framework\Contracts\Security\PermissionKeyInterface|\BackedEnum|string $permission): bool
            {
                return $this->guestAllowed;
            }
        };
    }

    protected function setUp(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        unset($_SESSION['user_id'], $_SESSION['guest_nickname']);
    }

    protected function tearDown(): void
    {
        unset($_SESSION['user_id'], $_SESSION['guest_nickname']);
    }

    public function testAuthenticatedUserBypassesGuestCheck(): void
    {
        $_SESSION['user_id'] = 10;
        $middleware = new GuestIdentityMiddleware(
            'thread.create',
            new GuestIdentityService(),
            $this->createRbac(false),
            new Translator()
        );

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

        $response = $middleware->process($request, $handler);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(10, $capturedUserId);
    }

    public function testGuestWithoutPermissionRedirectedToLogin(): void
    {
        $middleware = new GuestIdentityMiddleware(
            'thread.create',
            new GuestIdentityService(),
            $this->createRbac(false),
            new Translator()
        );

        $request = new Psr7Request('GET', route_path('threads.create'));
        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'OK');
            }
        };

        $response = $middleware->process($request, $handler);
        $this->assertSame(302, $response->getStatusCode());
        $this->assertStringContainsString(route_path('login.post'), $response->getHeaderLine('Location'));
    }

    public function testGuestWithPermissionOnGetPassesThrough(): void
    {
        $middleware = new GuestIdentityMiddleware(
            'thread.create',
            new GuestIdentityService(),
            $this->createRbac(true),
            new Translator()
        );

        $request = new Psr7Request('GET', route_path('threads.create'));
        $isGuest = false;

        $handler = new class ($isGuest) implements RequestHandlerInterface {
            public function __construct(private bool &$guest)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->guest = (bool)$request->getAttribute('is_guest_access');
                return new Psr7Response(200, [], 'OK');
            }
        };

        $response = $middleware->process($request, $handler);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue($isGuest);
    }

    public function testGuestMutationWithoutNicknameReturns422(): void
    {
        $middleware = new GuestIdentityMiddleware(
            'thread.create',
            new GuestIdentityService(),
            $this->createRbac(true),
            new Translator()
        );

        $request = (new Psr7Request('POST', route_path('threads.store')))
            ->withHeader('Accept', 'application/json')
            ->withParsedBody(['title' => 'Sample', 'content' => 'Sample content']);

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'OK');
            }
        };

        $response = $middleware->process($request, $handler);
        $this->assertSame(422, $response->getStatusCode());
        $payload = json_decode((string)$response->getBody(), true);
        $this->assertSame('guest_nickname_required', $payload['code']);
        $this->assertSame('guest_nickname_required', $payload['data']['code']);
    }

    public function testGuestMutationWithoutNicknamePreservesOldInputAndFlashesError(): void
    {
        $middleware = new GuestIdentityMiddleware(
            'thread.create',
            new GuestIdentityService(),
            $this->createRbac(true),
            new Translator()
        );

        $request = (new Psr7Request('POST', route_path('threads.store')))
            ->withParsedBody(['title' => 'Sample Title', 'content' => 'Sample content']);

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'OK');
            }
        };

        $response = $middleware->process($request, $handler);
        $this->assertSame(302, $response->getStatusCode());
        $this->assertNotEmpty($_SESSION['flash_error']);
        $this->assertSame('Sample Title', $_SESSION['old_input']['title']);
        $this->assertSame('Sample content', $_SESSION['old_input']['content']);
    }

    public function testGuestMutationWithInvalidNicknamePreservesOldInputAndFlashesError(): void
    {
        $middleware = new GuestIdentityMiddleware(
            'thread.create',
            new GuestIdentityService(),
            $this->createRbac(true),
            new Translator()
        );

        $request = (new Psr7Request('POST', route_path('threads.store')))
            ->withParsedBody([
                'title' => 'Sample Title',
                'content' => 'Sample content',
                'guest_nickname' => 'a',
            ]);

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'OK');
            }
        };

        $response = $middleware->process($request, $handler);
        $this->assertSame(302, $response->getStatusCode());
        $this->assertNotEmpty($_SESSION['flash_error']);
        $this->assertSame('Sample Title', $_SESSION['old_input']['title']);
        $this->assertSame('a', $_SESSION['old_input']['guest_nickname']);
    }

    public function testGuestMutationWithValidNicknamePassesThrough(): void
    {
        $middleware = new GuestIdentityMiddleware(
            'thread.create',
            new GuestIdentityService(),
            $this->createRbac(true),
            new Translator()
        );

        $request = (new Psr7Request('POST', route_path('threads.store')))
            ->withHeader('Accept', 'application/json')
            ->withParsedBody([
                'title' => 'Sample',
                'content' => 'Sample content',
                'guest_nickname' => 'ValidGuest',
            ]);

        $capturedNickname = null;
        $handler = new class ($capturedNickname) implements RequestHandlerInterface {
            public function __construct(private mixed &$nickname)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->nickname = $request->getAttribute('guest_nickname');
                return new Psr7Response(200, [], 'Created');
            }
        };

        $response = $middleware->process($request, $handler);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('ValidGuest', $capturedNickname);
    }
}
