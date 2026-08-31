<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Auth\JwtManager;
use App\Http\Middlewares\ApiAuthMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\ResponseInterface;
use Tests\Fixtures\PrincipalAuthorizationFake;

class DummyAuthHandler implements RequestHandlerInterface
{
    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $response = new Psr7Response();
        $response->getBody()->write('AUTH_USER:' . $request->getAttribute('auth_user_id', 0));
        return $response;
    }
}

class JwtAndApiAuthTest extends TestCase
{
    public function testJwtTokenGenerationAndValidation(): void
    {
        $jwt = new JwtManager('test-secret-key-value-with-32-bytes', 3600);
        $token = $jwt->generateToken(42, ['role' => 'admin']);

        $payload = $jwt->validateToken($token);
        $this->assertTrue($payload !== null, 'JWT Payload should not be null for valid token');
        $this->assertTrue($payload['sub'] === '42', 'JWT Subject should be 42');
        $this->assertTrue($payload['role'] === 'admin', 'JWT Claim role should be admin');
    }

    public function testApiAuthMiddlewareRejectsMissingToken(): void
    {
        $middleware = new ApiAuthMiddleware(new JwtManager('test-secret-key-value-with-32-bytes'));
        $request = new Psr7Request('GET', '/api/v1/user');

        $response = $middleware->process($request, new DummyAuthHandler());
        $this->assertTrue($response->getStatusCode() === 401, 'Request without token should return 401');
    }

    public function testApiAuthMiddlewareAcceptsValidJwt(): void
    {
        $jwtManager = new JwtManager('test-secret-key-value-with-32-bytes', 3600);
        $token = $jwtManager->generateToken(99);

        $middleware = new ApiAuthMiddleware($jwtManager, null, new PrincipalAuthorizationFake([99 => 2]));
        $request = (new Psr7Request('GET', '/api/v1/user'))->withHeader('Authorization', 'Bearer ' . $token);

        $response = $middleware->process($request, new DummyAuthHandler());
        $this->assertTrue($response->getStatusCode() === 200, 'Request with valid JWT should return 200');
        $this->assertTrue((string)$response->getBody() === 'AUTH_USER:99', 'Response body should confirm authenticated user 99');
    }
}
