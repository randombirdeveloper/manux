<?php

declare(strict_types=1);

namespace Tests\Integration\Security;

use App\Core\Config;
use App\Http\Middlewares\CsrfMiddleware;
use App\Http\Middlewares\SecurityHeadersMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Tenancy\TenantResolver;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class ReverseProxyAndCspSecurityTest extends TestCase
{
    private array $originalServer;
    private array $originalEnv;
    private array $originalTrustedProxies;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalServer = $_SERVER;
        $this->originalEnv = $_ENV;
        $this->originalTrustedProxies = (array)Config::get('security.trusted_proxies', []);
    }

    protected function tearDown(): void
    {
        $_SERVER = $this->originalServer;
        $_ENV = $this->originalEnv;
        Config::set('security.trusted_proxies', $this->originalTrustedProxies);
        parent::tearDown();
    }

    public function testIsHttpsWithDirectHttps(): void
    {
        $_SERVER['HTTPS'] = 'on';
        self::assertTrue(is_https());

        $_SERVER['HTTPS'] = 'off';
        $_SERVER['SERVER_PORT'] = '80';
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        unset($_SERVER['HTTP_X_FORWARDED_PROTO']);
        self::assertFalse(is_https());
    }

    public function testIsHttpsWithTrustedProxyXForwardedProto(): void
    {
        unset($_SERVER['HTTPS']);
        $_SERVER['SERVER_PORT'] = '8000';
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';

        self::assertTrue(is_https());

        $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'http';
        self::assertFalse(is_https());
    }

    public function testIsHttpsWithUntrustedProxyRejectsXForwardedProto(): void
    {
        unset($_SERVER['HTTPS']);
        $_SERVER['SERVER_PORT'] = '8000';
        $_SERVER['REMOTE_ADDR'] = '198.51.100.55';
        $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';

        self::assertFalse(is_https());
    }

    public function testIsHttpsWithFrontEndHttpsAndXForwardedSsl(): void
    {
        unset($_SERVER['HTTPS']);
        $_SERVER['SERVER_PORT'] = '8000';
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        unset($_SERVER['HTTP_X_FORWARDED_PROTO']);

        $_SERVER['HTTP_X_FORWARDED_SSL'] = 'on';
        self::assertTrue(is_https());

        unset($_SERVER['HTTP_X_FORWARDED_SSL']);
        $_SERVER['HTTP_FRONT_END_HTTPS'] = 'on';
        self::assertTrue(is_https());
    }

    public function testIsHttpsWithCloudflareVisitorScheme(): void
    {
        unset($_SERVER['HTTPS']);
        $_SERVER['SERVER_PORT'] = '8000';
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        unset($_SERVER['HTTP_X_FORWARDED_PROTO'], $_SERVER['HTTP_X_FORWARDED_SSL'], $_SERVER['HTTP_FRONT_END_HTTPS']);

        $_SERVER['HTTP_CF_VISITOR'] = '{"scheme":"https"}';
        self::assertTrue(is_https());

        $_SERVER['HTTP_CF_VISITOR'] = '{"scheme":"http"}';
        self::assertFalse(is_https());
    }

    public function testSiteUrlResolvesHttpsAndHostFromTrustedProxy(): void
    {
        unset($_SERVER['HTTPS']);
        $_SERVER['SERVER_PORT'] = '8000';
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $_SERVER['HTTP_HOST'] = '127.0.0.1:8000';
        $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
        $_SERVER['HTTP_X_FORWARDED_HOST'] = '91dc-151-250-47-18.ngrok-free.app';

        $searchUrl = site_url('arama');
        self::assertSame('https://91dc-151-250-47-18.ngrok-free.app/arama', $searchUrl);

        $styleUrl = site_url('themes/default/assets/css/style.css');
        self::assertSame('https://91dc-151-250-47-18.ngrok-free.app/themes/default/assets/css/style.css', $styleUrl);
    }

    public function testSecurityHeadersMiddlewareInjectsUpgradeInsecureRequestsOnHttps(): void
    {
        $_SERVER['HTTPS'] = 'off';
        $_SERVER['SERVER_PORT'] = '8000';
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $_SERVER['HTTP_HOST'] = '91dc-151-250-47-18.ngrok-free.app';
        $_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';

        $middleware = new SecurityHeadersMiddleware();
        $request = (new Psr7Request('GET', '/'))
            ->withHeader('X-Forwarded-Proto', 'https')
            ->withHeader('Host', '91dc-151-250-47-18.ngrok-free.app')
            ->withServerParams($_SERVER);

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200);
            }
        };

        $response = $middleware->process($request, $handler);
        $csp = $response->getHeaderLine('Content-Security-Policy');

        self::assertStringStartsWith('upgrade-insecure-requests;', $csp);
    }

    public function testSecurityHeadersMiddlewareOmitsUpgradeInsecureRequestsOnPlainHttp(): void
    {
        unset($_SERVER['HTTPS'], $_SERVER['HTTP_X_FORWARDED_PROTO']);
        $_SERVER['SERVER_PORT'] = '8000';
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $_SERVER['HTTP_HOST'] = 'localhost:8000';

        $middleware = new SecurityHeadersMiddleware();
        $request = (new Psr7Request('GET', '/'))
            ->withHeader('Host', 'localhost:8000')
            ->withServerParams($_SERVER);

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200);
            }
        };

        $response = $middleware->process($request, $handler);
        $csp = $response->getHeaderLine('Content-Security-Policy');

        self::assertStringNotContainsString('upgrade-insecure-requests', $csp);
    }

    public function testCsrfMiddlewareOriginValidationAcceptsForwardedHost(): void
    {
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        $_SERVER['HTTP_HOST'] = '127.0.0.1:8000';
        $_SERVER['HTTP_X_FORWARDED_HOST'] = '91dc-151-250-47-18.ngrok-free.app';

        CsrfMiddleware::ensureSessionStarted();
        $token = CsrfMiddleware::getToken();

        $middleware = new CsrfMiddleware();
        $request = (new Psr7Request('POST', '/api/v1/threads/create'))
            ->withHeader('Host', '127.0.0.1:8000')
            ->withHeader('X-Forwarded-Host', '91dc-151-250-47-18.ngrok-free.app')
            ->withHeader('Origin', 'https://91dc-151-250-47-18.ngrok-free.app')
            ->withHeader('X-CSRF-Token', $token)
            ->withServerParams($_SERVER);

        $handlerCalled = false;
        $handler = new class ($handlerCalled) implements RequestHandlerInterface {
            public bool $called = false;
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->called = true;
                return new Psr7Response(200);
            }
        };

        $response = $middleware->process($request, $handler);
        self::assertSame(200, $response->getStatusCode());
        self::assertTrue($handler->called);
    }

    public function testTenantResolverFallsBackToDefaultTenantForTunnelDomains(): void
    {
        $resolver = new TenantResolver();

        $ngrokRequest = new Psr7Request('GET', 'https://91dc-151-250-47-18.ngrok-free.app/akis');
        self::assertSame('default', $resolver->resolve($ngrokRequest));
        self::assertSame('default', $resolver->resolveHostTenant($ngrokRequest));

        $localtRequest = new Psr7Request('GET', 'https://mysubdomain.loca.lt/akis');
        self::assertSame('default', $resolver->resolve($localtRequest));
        self::assertSame('default', $resolver->resolveHostTenant($localtRequest));

        $cloudflareRequest = new Psr7Request('GET', 'https://randomsubdomain.trycloudflare.com/akis');
        self::assertSame('default', $resolver->resolve($cloudflareRequest));
        self::assertSame('default', $resolver->resolveHostTenant($cloudflareRequest));

        $multiTenantRequest = new Psr7Request('GET', 'https://community2.forum.com/akis');
        self::assertSame('community2', $resolver->resolve($multiTenantRequest));
    }
}
