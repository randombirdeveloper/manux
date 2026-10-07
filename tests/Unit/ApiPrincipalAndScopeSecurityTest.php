<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Auth\JwtManager;
use App\Http\Middlewares\ApiAuthMiddleware;
use App\Http\Middlewares\ApiPermissionMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Tests\Fixtures\PrincipalAuthorizationFake;

final class ApiPrincipalAndScopeSecurityTest extends TestCase
{
    public function testValidSignatureForMissingPrincipalIsRejected(): void
    {
        $jwt = new JwtManager('test-secret-key-value-with-32-bytes');
        $token = $jwt->generateToken(404);
        $middleware = new ApiAuthMiddleware($jwt, null, new PrincipalAuthorizationFake());
        $handler = $this->handler();
        $request = (new Psr7Request('GET', route_path('api.v1.get.notifications')))
            ->withHeader('Authorization', 'Bearer ' . $token);

        $response = $middleware->process($request, $handler);

        $this->assertSame(401, $response->getStatusCode());
    }

    public function testPersonalAccessTokenScopeMustCoverRoutePermission(): void
    {
        $authorization = new PrincipalAuthorizationFake([7 => 2], [7 => ['thread.create']]);
        $middleware = new ApiPermissionMiddleware('thread.create', $authorization);
        $handler = $this->handler();
        $request = (new Psr7Request('POST', route_path('api.v1.post.threads')))
            ->withAttribute('auth_user_id', 7)
            ->withAttribute('auth_token_id', 3)
            ->withAttribute('auth_token_scopes', ['post.create']);

        $response = $middleware->process($request, $handler);

        $this->assertSame(403, $response->getStatusCode());
    }

    public function testPersonalAccessTokenWildcardScopeAllowsCoveredRoutePermission(): void
    {
        $authorization = new PrincipalAuthorizationFake([7 => 2], [7 => ['thread.create']]);
        $middleware = new ApiPermissionMiddleware('thread.create', $authorization);
        $handler = $this->handler();
        $request = (new Psr7Request('POST', route_path('api.v1.post.threads')))
            ->withAttribute('auth_user_id', 7)
            ->withAttribute('auth_token_id', 3)
            ->withAttribute('auth_token_scopes', ['thread.*']);

        $response = $middleware->process($request, $handler);

        $this->assertSame(200, $response->getStatusCode());
    }

    private function handler(): RequestHandlerInterface
    {
        return new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response();
            }
        };
    }
}
