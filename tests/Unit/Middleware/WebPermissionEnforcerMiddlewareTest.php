<?php

declare(strict_types=1);

namespace Tests\Unit\Middleware;

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Auth\RbacEngine;
use App\Http\Middlewares\WebPermissionEnforcerMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class WebPermissionEnforcerMiddlewareTest extends TestCase
{
    private function createAuthorization(bool $allowed): PrincipalAuthorizationInterface
    {
        return new class ($allowed) implements PrincipalAuthorizationInterface {
            public function __construct(private readonly bool $allowed)
            {
            }

            public function allows(int $userId, \Framework\Contracts\Security\PermissionKeyInterface|\App\Domain\Enums\SystemCapability|string $permission, ?int $tenantId = null): bool
            {
                return $this->allowed;
            }

            public function roleId(int $userId, ?int $tenantId = null): ?int
            {
                return 1;
            }

            public function hasCapability(int $userId, \Framework\Contracts\Security\PermissionKeyInterface|\App\Domain\Enums\SystemCapability|string $capability, ?int $tenantId = null): bool
            {
                return $this->allowed;
            }

            public function roleHasCapability(int $roleId, \Framework\Contracts\Security\PermissionKeyInterface|\App\Domain\Enums\SystemCapability|string $capability): bool
            {
                return $this->allowed;
            }

            public function roleCapabilities(int $roleId): array
            {
                return [];
            }

            public function userCapabilities(int $userId, ?int $tenantId = null): array
            {
                return [];
            }

            public function roleSlug(int $userId): ?string
            {
                return 'member';
            }
        };
    }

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

    public function testRequestWithoutPermissionPassesThrough(): void
    {
        $middleware = new WebPermissionEnforcerMiddleware(
            $this->createAuthorization(false),
            $this->createRbac(false),
            new Translator()
        );

        $request = new Psr7Request('GET', '/');
        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'Public');
            }
        };

        $response = $middleware->process($request, $handler);
        $this->assertSame(200, $response->getStatusCode());
    }

    public function testAuthorizedUserPassesThrough(): void
    {
        $middleware = new WebPermissionEnforcerMiddleware(
            $this->createAuthorization(true),
            $this->createRbac(false),
            new Translator()
        );

        $request = (new Psr7Request('GET', route_path('threads.edit', ['id' => 1])))
            ->withAttribute('permission', 'thread.edit')
            ->withAttribute('auth_user_id', 5);

        $capturedGranted = null;
        $handler = new class ($capturedGranted) implements RequestHandlerInterface {
            public function __construct(private mixed &$granted)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->granted = $request->getAttribute('granted_permission');
                return new Psr7Response(200, [], 'OK');
            }
        };

        $response = $middleware->process($request, $handler);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('thread.edit', $capturedGranted);
    }

    public function testUnauthorizedUserReceivesForbidden(): void
    {
        $middleware = new WebPermissionEnforcerMiddleware(
            $this->createAuthorization(false),
            $this->createRbac(false),
            new Translator()
        );

        $request = (new Psr7Request('GET', route_path('threads.edit', ['id' => 1])))
            ->withAttribute('permission', 'thread.edit')
            ->withAttribute('auth_user_id', 5);

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'OK');
            }
        };

        $response = $middleware->process($request, $handler);
        $this->assertSame(403, $response->getStatusCode());
    }

    public function testGuestWithPermissionPassesThrough(): void
    {
        $middleware = new WebPermissionEnforcerMiddleware(
            $this->createAuthorization(false),
            $this->createRbac(true),
            new Translator()
        );

        $request = (new Psr7Request('GET', route_path('threads.create')))
            ->withAttribute('permission', 'thread.create');

        $isGuestAccess = false;
        $handler = new class ($isGuestAccess) implements RequestHandlerInterface {
            public function __construct(private bool &$isGuest)
            {
            }

            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->isGuest = (bool)$request->getAttribute('is_guest_access', false);
                return new Psr7Response(200, [], 'GuestOK');
            }
        };

        $response = $middleware->process($request, $handler);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertTrue($isGuestAccess);
    }

    public function testGuestWithoutPermissionReceivesForbidden(): void
    {
        $middleware = new WebPermissionEnforcerMiddleware(
            $this->createAuthorization(false),
            $this->createRbac(false),
            new Translator()
        );

        $request = (new Psr7Request('GET', route_path('threads.create')))
            ->withAttribute('permission', 'thread.create')
            ->withHeader('Accept', 'application/json');

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'OK');
            }
        };

        $response = $middleware->process($request, $handler);
        $this->assertSame(403, $response->getStatusCode());
    }
}
