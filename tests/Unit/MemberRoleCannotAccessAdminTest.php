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

final class MemberRoleCannotAccessAdminTest extends TestCase
{
    public function testAuthenticatedMemberWithoutAdminPermissionIsForbidden(): void
    {
        $_SESSION = ['user_id' => 42, 'role_id' => 4];
        $middleware = new AdminAuthMiddleware(new PrincipalAuthorizationFake([42 => 4]));
        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200);
            }
        };

        $response = $middleware->process(
            (new Psr7Request('GET', '/admin/dashboard'))->withHeader('Accept', 'application/json'),
            $handler
        );

        self::assertSame(403, $response->getStatusCode());
    }
}
