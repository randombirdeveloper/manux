<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Auth\JwtManager;
use App\Http\Middlewares\AdminAuthMiddleware;
use App\Http\Middlewares\ApiAuthMiddleware;
use App\Http\Middlewares\CorsMiddleware;
use App\Http\Middlewares\CsrfMiddleware;
use App\Http\Middlewares\DemoModeMiddleware;
use App\Http\Middlewares\ErrorHandlingMiddleware;
use App\Http\Middlewares\IdempotencyMiddleware;
use App\Http\Middlewares\LocaleMiddleware;
use App\Http\Middlewares\RateLimiterMiddleware;
use App\Http\Middlewares\RequestIdMiddleware;
use App\Http\Middlewares\RequestLoggerMiddleware;
use App\Http\Middlewares\SecurityHeadersMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class MiddlewaresDummyHandler implements RequestHandlerInterface
{
    public bool $called = false;
    public ?ServerRequestInterface $lastRequest = null;
    public ResponseInterface $responseToReturn;

    public function __construct(?ResponseInterface $response = null)
    {
        $this->responseToReturn = $response ?? new Psr7Response(200, ['Content-Type' => 'text/html'], 'OK');
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        $this->called = true;
        $this->lastRequest = $request;
        return $this->responseToReturn;
    }
}

class MiddlewaresExhaustiveEdgeCasesTest extends TestCase
{
    protected function setUp(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
        }
    }

    public function testAdminAuthMiddlewareNonAdminPathPassthrough(): void
    {
        $middleware = new AdminAuthMiddleware();
        $request = new Psr7Request('GET', '/home');
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertTrue($handler->called);
        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testAdminAuthMiddlewareLoginWhitelisted(): void
    {
        $middleware = new AdminAuthMiddleware();
        $request = new Psr7Request('GET', '/admin/login');
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertTrue($handler->called);
    }

    public function testAdminAuthMiddlewareUnauthenticatedRedirects(): void
    {
        $_SESSION = [];
        $middleware = new AdminAuthMiddleware();
        $request = new Psr7Request('GET', '/admin/dashboard');
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertFalse($handler->called);
        $this->assertEquals(302, $response->getStatusCode());
        $this->assertTrue($response->hasHeader('Location'));
    }

    public function testAdminAuthMiddlewareUnauthenticatedJsonReturnsUnauthorized(): void
    {
        $_SESSION = [];
        $middleware = new AdminAuthMiddleware();
        $request = new Psr7Request('GET', '/admin/dashboard', ['Accept' => 'application/json']);
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertFalse($handler->called);
        $this->assertEquals(401, $response->getStatusCode());
    }

    public function testAdminAuthMiddlewareForbiddenRole(): void
    {
        $_SESSION = [
            'admin_authenticated' => true,
            'user_id' => 10,
            'role_id' => 4, // Normal user, not admin
        ];
        $middleware = new AdminAuthMiddleware();
        $request = new Psr7Request('GET', '/admin/dashboard');
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertFalse($handler->called);
        $this->assertEquals(403, $response->getStatusCode());
    }

    public function testAdminAuthMiddlewareAuthenticatedAdminInjectsAttributes(): void
    {
        $_SESSION = [
            'admin_authenticated' => true,
            'user_id' => 5,
            'role_id' => 1,
        ];
        $middleware = new AdminAuthMiddleware();
        $request = new Psr7Request('GET', '/admin/dashboard');
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertTrue($handler->called);
        $this->assertNotNull($handler->lastRequest);
        $this->assertEquals(5, $handler->lastRequest->getAttribute('user_id'));
        $this->assertEquals(1, $handler->lastRequest->getAttribute('role_id'));
        $this->assertTrue($handler->lastRequest->getAttribute('is_admin'));
    }

    public function testApiAuthMiddlewareValidTokenPassesThrough(): void
    {
        $jwt = new JwtManager('secret_key_123');
        $token = $jwt->generateToken(42, ['email' => 'test@user.com']);

        $middleware = new ApiAuthMiddleware($jwt);
        $request = new Psr7Request('GET', '/api/v1/user/profile', ['Authorization' => 'Bearer ' . $token]);
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertTrue($handler->called);
        $this->assertEquals(42, $handler->lastRequest->getAttribute('auth_user_id'));
    }

    public function testApiAuthMiddlewareMissingTokenReturns401(): void
    {
        $middleware = new ApiAuthMiddleware();
        $request = new Psr7Request('GET', '/api/v1/user/profile');
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertFalse($handler->called);
        $this->assertEquals(401, $response->getStatusCode());
    }

    public function testCorsMiddlewarePreflightOptions(): void
    {
        $middleware = new CorsMiddleware();
        $request = new Psr7Request('OPTIONS', '/api/v1/threads', ['Origin' => 'http://example.com']);
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertEquals(204, $response->getStatusCode());
        $this->assertTrue($response->hasHeader('Access-Control-Allow-Origin'));
        $this->assertTrue($response->hasHeader('Access-Control-Allow-Methods'));
    }

    public function testCorsMiddlewareAddsHeadersToNormalResponse(): void
    {
        $middleware = new CorsMiddleware();
        $request = new Psr7Request('GET', '/api/v1/threads', ['Origin' => 'http://example.com']);
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertTrue($handler->called);
        $this->assertTrue($response->hasHeader('Access-Control-Allow-Origin'));
    }

    public function testCsrfMiddlewareSafeMethodsBypass(): void
    {
        $middleware = new CsrfMiddleware();
        $request = new Psr7Request('GET', '/forum/thread');
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertTrue($handler->called);
    }

    public function testCsrfMiddlewareInvalidTokenReturns403(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION['csrf_token'] = 'valid_token_123';

        $middleware = new CsrfMiddleware();
        $request = new Psr7Request('POST', '/forum/thread/create', [], json_encode(['_token' => 'invalid_token']));
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertFalse($handler->called);
        $this->assertEquals(403, $response->getStatusCode());
    }

    public function testDemoModeMiddlewareBlocksMutatingRequestsInDemoMode(): void
    {
        $_ENV['DEMO_MODE'] = 'true';
        putenv('DEMO_MODE=true');

        $middleware = new DemoModeMiddleware();
        $request = new Psr7Request('POST', '/admin/settings');
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertFalse($handler->called);
        $this->assertEquals(403, $response->getStatusCode());

        putenv('DEMO_MODE=false');
        $_ENV['DEMO_MODE'] = 'false';
    }

    public function testDemoModeMiddlewareAllowsGetInDemoMode(): void
    {
        $_ENV['DEMO_MODE'] = 'true';
        putenv('DEMO_MODE=true');

        $middleware = new DemoModeMiddleware();
        $request = new Psr7Request('GET', '/admin/settings');
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertTrue($handler->called);

        putenv('DEMO_MODE=false');
        $_ENV['DEMO_MODE'] = 'false';
    }

    public function testErrorHandlingMiddlewareCatchesException(): void
    {
        $middleware = new ErrorHandlingMiddleware();
        $request = new Psr7Request('GET', '/error-trigger');
        $failingHandler = new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface {
                throw new \RuntimeException('Database connection lost');
            }
        };

        $response = $middleware->process($request, $failingHandler);

        $this->assertEquals(500, $response->getStatusCode());
    }

    public function testIdempotencyMiddlewarePassesGETRequests(): void
    {
        $middleware = new IdempotencyMiddleware();
        $request = new Psr7Request('GET', '/api/v1/posts');
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertTrue($handler->called);
    }

    public function testLocaleMiddlewareParsesAcceptLanguage(): void
    {
        $middleware = new LocaleMiddleware();
        $request = new Psr7Request('GET', '/', ['Accept-Language' => 'tr-TR,tr;q=0.9,en;q=0.8']);
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertTrue($handler->called);
        $this->assertEquals('tr', $handler->lastRequest->getAttribute('locale'));
    }

    public function testRateLimiterMiddlewareInjectsRateLimitHeaders(): void
    {
        $middleware = new RateLimiterMiddleware(null, 60, 60, 'test_unique_prefix');
        $request = (new Psr7Request('GET', '/api/v1/search'))->withAttribute('user_id', 9999);
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertTrue($handler->called);
        $this->assertTrue($response->hasHeader('X-RateLimit-Limit') || $response->hasHeader('X-RateLimit-Remaining'));
    }

    public function testRequestIdMiddlewareInjectsRequestIdHeader(): void
    {
        $middleware = new RequestIdMiddleware();
        $request = new Psr7Request('GET', '/api/v1/status');
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertTrue($handler->called);
        $this->assertTrue($response->hasHeader('X-Request-ID'));
    }

    public function testSecurityHeadersMiddlewareInjectsSecurityHeaders(): void
    {
        $middleware = new SecurityHeadersMiddleware();
        $request = new Psr7Request('GET', '/');
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertTrue($handler->called);
        $this->assertTrue($response->hasHeader('X-Frame-Options'));
        $this->assertTrue($response->hasHeader('X-Content-Type-Options'));
        $this->assertTrue($response->hasHeader('Content-Security-Policy'));
    }
}
