<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Auth\JwtManager;
use App\Http\Middlewares\CsrfMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class CsrfBearerAuthenticationTest extends TestCase
{
    public function testValidBearerBypassesSessionCsrf(): void
    {
        $jwt = new JwtManager('csrf-test-secret-value-with-32-bytes');
        $middleware = new CsrfMiddleware($jwt);
        $handler = $this->successfulHandler();
        $request = (new Psr7Request('POST', route_path('api.v1.post.threads')))
            ->withHeader('Authorization', 'Bearer ' . $jwt->generateToken(42));

        $response = $middleware->process($request, $handler);

        $this->assertSame(200, $response->getStatusCode());
    }

    public function testInvalidBearerDoesNotBypassCsrf(): void
    {
        $middleware = new CsrfMiddleware(new JwtManager('csrf-test-secret-value-with-32-bytes'));
        $handler = $this->successfulHandler();
        $request = (new Psr7Request('POST', route_path('api.v1.post.threads')))
            ->withHeader('Authorization', 'Bearer invalid-token')
            ->withHeader('X-CSRF-Token', 'invalid-csrf-token');

        $response = $middleware->process($request, $handler);

        $this->assertSame(403, $response->getStatusCode());
    }

    public function testTelemetryWebVitalsBypassesCsrf(): void
    {
        $middleware = new CsrfMiddleware(new JwtManager('csrf-test-secret-value-with-32-bytes'));
        $handler = $this->successfulHandler();
        $request = new Psr7Request('POST', '/api/v1/telemetry/web-vitals');

        $response = $middleware->process($request, $handler);

        $this->assertSame(200, $response->getStatusCode());
    }

    private function successfulHandler(): RequestHandlerInterface
    {
        return new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200);
            }
        };
    }
}
