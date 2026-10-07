<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Middlewares\AdminAuthMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Tests\Fixtures\PrincipalAuthorizationFake;

final class AdminSessionFlagCannotBypassPermissionTest extends TestCase
{
    public function testLegacySessionFlagWithoutPrincipalCannotEnterAdmin(): void
    {
        $_SESSION = ['admin_authenticated' => true];
        $middleware = new AdminAuthMiddleware(new PrincipalAuthorizationFake());
        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200);
            }
        };

        $response = $middleware->process(new Psr7Request('GET', '/admin/dashboard'), $handler);

        self::assertSame(302, $response->getStatusCode());
    }
}
