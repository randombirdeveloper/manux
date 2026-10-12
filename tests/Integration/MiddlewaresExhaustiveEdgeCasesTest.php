<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Auth\RbacEngine;
use App\Auth\JwtManager;
use App\Core\Config;
use App\Database\EntityManager;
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
use App\Infrastructure\Authorization\EntityManagerPrincipalAuthorization;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Tests\Fixtures\PrincipalAuthorizationFake;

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
    private array $corsAllowedOrigins;
    private bool $corsSupportsCredentials;

    private function adminMiddleware(): AdminAuthMiddleware
    {
        $entityManager = new EntityManager();
        return new AdminAuthMiddleware(new EntityManagerPrincipalAuthorization(
            $entityManager,
            new RbacEngine(
                new \App\Infrastructure\Persistence\EntityManagerRoleRepository($entityManager),
                new \App\Infrastructure\Persistence\EntityManagerPermissionRepository($entityManager),
                new \App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseRolePermissionRepository($entityManager)
            )
        ));
    }

    protected function setUp(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];
        $this->corsAllowedOrigins = (array)Config::get('cors.allowed_origins', []);
        $this->corsSupportsCredentials = (bool)Config::get('cors.supports_credentials', false);
    }

    protected function tearDown(): void
    {
        Config::set('cors.allowed_origins', $this->corsAllowedOrigins);
        Config::set('cors.supports_credentials', $this->corsSupportsCredentials);
        parent::tearDown();
    }

    public function testAdminAuthMiddlewareNonAdminPathPassthrough(): void
    {
        $middleware = $this->adminMiddleware();
        $request = new Psr7Request('GET', '/home');
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertTrue($handler->called);
        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testAdminAuthMiddlewareLoginWhitelisted(): void
    {
        $middleware = $this->adminMiddleware();
        $request = new Psr7Request('GET', route_path('admin.login'));
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertTrue($handler->called);
    }

    public function testAdminAuthMiddlewareUnauthenticatedRedirects(): void
    {
        $_SESSION = [];
        $middleware = $this->adminMiddleware();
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
        $middleware = $this->adminMiddleware();
        $request = new Psr7Request('GET', '/admin/dashboard', ['Accept' => 'application/json']);
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertFalse($handler->called);
        $this->assertEquals(401, $response->getStatusCode());
    }

    public function testAdminAuthMiddlewareForbiddenRole(): void
    {
        $_SESSION = [
            'user_id' => 10,
            'role_id' => 4,
        ];
        $middleware = new AdminAuthMiddleware(new PrincipalAuthorizationFake([10 => 4]));
        $request = new Psr7Request('GET', '/admin/dashboard');
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertFalse($handler->called);
        $this->assertEquals(403, $response->getStatusCode());
    }

    public function testAdminAuthMiddlewareAuthenticatedAdminInjectsAttributes(): void
    {
        $entityManager = new \App\Database\EntityManager();
        $role = $entityManager->findOneBy(\App\Domain\Entities\Role::class, ['code' => 'super_admin'])
            ?? $entityManager->findOneBy(\App\Domain\Entities\Role::class, ['slug' => 'super_admin'])
            ?? $entityManager->find(\App\Domain\Entities\Role::class, 1);
        $user = $entityManager->findOneBy(\App\Domain\Entities\User::class, ['username' => 'admin'])
            ?? $entityManager->find(\App\Domain\Entities\User::class, 1);
        $userId = (int)($user?->id ?? 1);
        $roleId = (int)($role?->id ?? 1);
        $_SESSION = [
            'user_id' => $userId,
            'role_id' => $roleId,
        ];
        $middleware = $this->adminMiddleware();
        $request = new Psr7Request('GET', '/admin/dashboard');
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertTrue($handler->called);
        $this->assertNotNull($handler->lastRequest);
        $this->assertEquals($userId, $handler->lastRequest->getAttribute('user_id'));
        $this->assertEquals($roleId, $handler->lastRequest->getAttribute('role_id'));
        $this->assertTrue($handler->lastRequest->getAttribute('granted_admin_access'));
    }

    public function testApiAuthMiddlewareValidTokenPassesThrough(): void
    {
        $jwt = new JwtManager('test-secret-key-value-with-32-bytes');
        $token = $jwt->generateToken(42, ['email' => 'test@user.com']);

        $middleware = new ApiAuthMiddleware($jwt, null, new \Tests\Fixtures\PrincipalAuthorizationFake([42 => 2]));
        $request = new Psr7Request('GET', route('api.v1.patch.user.profile'), ['Authorization' => 'Bearer ' . $token]);
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertTrue($handler->called);
        $this->assertEquals(42, $handler->lastRequest->getAttribute('auth_user_id'));
    }

    public function testApiAuthMiddlewareMissingTokenReturns401(): void
    {
        $middleware = new ApiAuthMiddleware();
        $request = new Psr7Request('GET', route('api.v1.patch.user.profile'));
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertFalse($handler->called);
        $this->assertEquals(401, $response->getStatusCode());
    }

    public function testCorsMiddlewarePreflightOptions(): void
    {
        Config::set('cors.allowed_origins', ['http://example.com']);
        Config::set('cors.supports_credentials', false);
        $middleware = new CorsMiddleware();
        $request = new Psr7Request('OPTIONS', route_path('api.v1.post.threads'), ['Origin' => 'http://example.com']);
        $handler = new MiddlewaresDummyHandler();

        $response = $middleware->process($request, $handler);

        $this->assertEquals(204, $response->getStatusCode());
        $this->assertTrue($response->hasHeader('Access-Control-Allow-Origin'));
        $this->assertTrue($response->hasHeader('Access-Control-Allow-Methods'));
    }

    public function testCorsMiddlewareAddsHeadersToNormalResponse(): void
    {
        Config::set('cors.allowed_origins', ['http://example.com']);
        Config::set('cors.supports_credentials', false);
        $middleware = new CorsMiddleware();
        $request = new Psr7Request('GET', route_path('api.v1.post.threads'), ['Origin' => 'http://example.com']);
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
        $request = new Psr7Request('POST', route_path('admin.settings.store'));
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
        $request = new Psr7Request('GET', route_path('admin.settings.store'));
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
        $failingHandler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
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
