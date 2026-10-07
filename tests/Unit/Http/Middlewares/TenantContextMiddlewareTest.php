<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Middlewares;

use App\Http\Middlewares\TenantContextMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Tenancy\TenantResolver;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class TenantContextMiddlewareTest extends TestCase
{
    private TenantContextMiddleware $middleware;

    protected function setUp(): void
    {
        $this->middleware = new TenantContextMiddleware(new TenantResolver());
    }

    public function testDefaultTenantResolvedWhenNoHeaderOrSubdomainPresent(): void
    {
        $request = new Psr7Request('GET', 'http://example.com/api/v1/threads');

        $handler = new class () implements RequestHandlerInterface {
            public ?string $capturedTenant = null;
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->capturedTenant = $request->getAttribute('tenant_id');
                return new Psr7Response(200);
            }
        };

        $this->middleware->process($request, $handler);

        self::assertSame('default', $handler->capturedTenant);
    }

    public function testHeaderResolvesTenantContext(): void
    {
        $request = (new Psr7Request('GET', 'http://example.com/api/v1/threads'))
            ->withHeader('X-Tenant-ID', 'tenant_alpha');

        $handler = new class () implements RequestHandlerInterface {
            public ?string $capturedTenant = null;
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->capturedTenant = $request->getAttribute('tenant_id');
                return new Psr7Response(200);
            }
        };

        $this->middleware->process($request, $handler);

        self::assertSame('tenant_alpha', $handler->capturedTenant);
    }

    public function testJwtClaimOverridesHeaderToPreventSpoofing(): void
    {
        $request = (new Psr7Request('GET', 'http://example.com/api/v1/threads'))
            ->withHeader('X-Tenant-ID', 'malicious_spoofed_tenant')
            ->withAttribute('auth_claims', ['tenant_id' => 'verified_jwt_tenant']);

        $handler = new class () implements RequestHandlerInterface {
            public ?string $capturedTenant = null;
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->capturedTenant = $request->getAttribute('tenant_id');
                return new Psr7Response(200);
            }
        };

        $this->middleware->process($request, $handler);

        self::assertSame('verified_jwt_tenant', $handler->capturedTenant);
    }

    public function testSubdomainResolvesTenantWhenHeaderAbsent(): void
    {
        $headers = ['Host' => 'tenant-corp.example.com'];
        $request = new Psr7Request('GET', 'http://tenant-corp.example.com/api/v1/threads', $headers);

        $handler = new class () implements RequestHandlerInterface {
            public ?string $capturedTenant = null;
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->capturedTenant = $request->getAttribute('tenant_id');
                return new Psr7Response(200);
            }
        };

        $this->middleware->process($request, $handler);

        self::assertSame('tenant-corp', $handler->capturedTenant);
    }
}
