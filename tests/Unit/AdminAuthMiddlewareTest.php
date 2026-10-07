<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Http\Middlewares\AdminAuthMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use Psr\Http\Server\RequestHandlerInterface;
use Tests\Fixtures\PrincipalAuthorizationFake;

class AdminAuthMiddlewareTest extends TestCase
{
    public function testUnauthenticatedAdminRequestRedirectsToLogin(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        unset($_SESSION['user_id'], $_SESSION['role_id']);

        $middleware = new AdminAuthMiddleware(new PrincipalAuthorizationFake());
        $request = new Psr7Request('GET', '/admin/dashboard');

        $handler = new class () implements RequestHandlerInterface {
            public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
            {
                return new Psr7Response(200, [], 'OK');
            }
        };

        $response = $middleware->process($request, $handler);
        $this->assertTrue($response->getStatusCode() === 302, 'Unauthenticated admin request must return 302 redirect');
        $location = $response->getHeaderLine('Location');
        $this->assertTrue(str_contains($location, route_path('admin.login', [], 'tr')) || str_contains($location, route_path('admin.login')), 'Redirect location must be admin login');
    }

    public function testLoginRoutePassesThroughWithoutAuth(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        unset($_SESSION['user_id'], $_SESSION['role_id']);

        $middleware = new AdminAuthMiddleware(new PrincipalAuthorizationFake());
        $request = new Psr7Request('GET', route_path('admin.login'));

        $handler = new class () implements RequestHandlerInterface {
            public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
            {
                return new Psr7Response(200, [], 'Login Page');
            }
        };

        $response = $middleware->process($request, $handler);
        $this->assertTrue($response->getStatusCode() === 200, 'Login route must pass through');

        $trRequest = new Psr7Request('GET', route_path('admin.login', [], 'tr'));
        $trResponse = $middleware->process($trRequest, $handler);
        $this->assertTrue($trResponse->getStatusCode() === 200, 'Turkish login route must pass through');
    }

    public function testAuthenticatedAdminRequestPassesThrough(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION['user_id'] = 1;
        $_SESSION['role_id'] = 1;

        $middleware = new AdminAuthMiddleware(new PrincipalAuthorizationFake(
            [1 => 1],
            [1 => ['system.admin_access']]
        ));
        $request = new Psr7Request('GET', '/admin/dashboard');

        $handler = new class () implements RequestHandlerInterface {
            public bool $receivedAdminAttribute = false;

            public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
            {
                $this->receivedAdminAttribute = $request->getAttribute('granted_admin_access') === true;
                return new Psr7Response(200, [], 'Admin Dashboard');
            }
        };

        $response = $middleware->process($request, $handler);
        $this->assertTrue($handler->receivedAdminAttribute, 'Request must have granted admin access attribute');
        $this->assertTrue($response->getStatusCode() === 200, 'Authenticated admin request must pass through with 200 status');
    }
}
