<?php

declare(strict_types=1);

namespace Tests\Unit\Tenancy;

use App\Http\Psr7Request;
use App\Tenancy\TenantResolver;
use PHPUnit\Framework\TestCase;

final class TenantResolverHostResolutionTest extends TestCase
{
    private TenantResolver $resolver;

    protected function setUp(): void
    {
        $this->resolver = new TenantResolver();
    }

    public function testLocalhostResolvesToDefaultTenant(): void
    {
        $request = new Psr7Request('GET', 'http://localhost/akis');
        self::assertSame('default', $this->resolver->resolve($request));
        self::assertSame('default', $this->resolver->resolveHostTenant($request));

        $requestWithPort = new Psr7Request('GET', 'http://localhost:8000/akis');
        self::assertSame('default', $this->resolver->resolve($requestWithPort));
        self::assertSame('default', $this->resolver->resolveHostTenant($requestWithPort));
    }

    public function testIpv4AddressesResolveToDefaultTenant(): void
    {
        $request127 = new Psr7Request('GET', 'http://127.0.0.1/akis');
        self::assertSame('default', $this->resolver->resolve($request127));
        self::assertSame('default', $this->resolver->resolveHostTenant($request127));

        $requestWithPort = new Psr7Request('GET', 'http://127.0.0.1:8000/akis');
        self::assertSame('default', $this->resolver->resolve($requestWithPort));
        self::assertSame('default', $this->resolver->resolveHostTenant($requestWithPort));

        $requestPrivateIp = new Psr7Request('GET', 'http://192.168.1.50/akis');
        self::assertSame('default', $this->resolver->resolve($requestPrivateIp));
        self::assertSame('default', $this->resolver->resolveHostTenant($requestPrivateIp));
    }

    public function testIpv6AddressesResolveToDefaultTenant(): void
    {
        $requestIpv6 = new Psr7Request('GET', 'http://[::1]/akis');
        self::assertSame('default', $this->resolver->resolve($requestIpv6));
        self::assertSame('default', $this->resolver->resolveHostTenant($requestIpv6));

        $requestIpv6Port = new Psr7Request('GET', 'http://[::1]:8080/akis');
        self::assertSame('default', $this->resolver->resolve($requestIpv6Port));
        self::assertSame('default', $this->resolver->resolveHostTenant($requestIpv6Port));
    }

    public function testSubdomainResolvesToNormalizedTenant(): void
    {
        $request = new Psr7Request('GET', 'http://community2.forum.local/akis');
        self::assertSame('community2', $this->resolver->resolve($request));
        self::assertSame('community2', $this->resolver->resolveHostTenant($request));

        $requestWithPort = new Psr7Request('GET', 'http://tenant_alpha.example.com:8000/akis');
        self::assertSame('tenant_alpha', $this->resolver->resolve($requestWithPort));
        self::assertSame('tenant_alpha', $this->resolver->resolveHostTenant($requestWithPort));
    }

    public function testWwwAndApiSubdomainsFallbackToDefaultTenant(): void
    {
        $requestWww = new Psr7Request('GET', 'http://www.forum.com/akis');
        self::assertSame('default', $this->resolver->resolve($requestWww));
        self::assertSame('default', $this->resolver->resolveHostTenant($requestWww));

        $requestApi = new Psr7Request('GET', 'http://api.forum.com/akis');
        self::assertSame('default', $this->resolver->resolve($requestApi));
        self::assertSame('default', $this->resolver->resolveHostTenant($requestApi));
    }

    public function testDomainWithoutSubdomainFallsBackToDefaultTenant(): void
    {
        $request = new Psr7Request('GET', 'http://example.com/akis');
        self::assertSame('default', $this->resolver->resolve($request));
        self::assertSame('default', $this->resolver->resolveHostTenant($request));
    }

    public function testHeaderTenantOverridesHost(): void
    {
        $request = (new Psr7Request('GET', 'http://community2.forum.com/akis'))
            ->withHeader('X-Tenant-ID', 'tenant_special');

        self::assertSame('tenant_special', $this->resolver->resolve($request));
        self::assertSame('community2', $this->resolver->resolveHostTenant($request));
    }
}
