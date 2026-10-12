<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use App\Http\Psr7Request;
use App\Security\ClientIpResolver;
use PHPUnit\Framework\TestCase;

final class ClientIpResolverTest extends TestCase
{
    public function testUntrustedProxyUsesRemoteAddr(): void
    {
        $resolver = new ClientIpResolver(['10.0.0.1'], ['x-forwarded-for']);
        $request = (new Psr7Request('GET', '/'))
            ->withServerParams(['REMOTE_ADDR' => '203.0.113.195'])
            ->withHeader('X-Forwarded-For', '198.51.100.22');

        $this->assertSame('203.0.113.195', $resolver->resolve($request));
    }

    public function testTrustedProxyResolvesXForwardedFor(): void
    {
        $resolver = new ClientIpResolver(['127.0.0.1', '10.0.0.1'], ['x-forwarded-for']);
        $request = (new Psr7Request('GET', '/'))
            ->withServerParams(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeader('X-Forwarded-For', '198.51.100.44, 10.0.0.1');

        $this->assertSame('198.51.100.44', $resolver->resolve($request));
    }

    public function testTrustedProxyResolvesCloudflareHeader(): void
    {
        $resolver = new ClientIpResolver(['172.16.0.0/12'], ['cf-connecting-ip', 'x-forwarded-for']);
        $request = (new Psr7Request('GET', '/'))
            ->withServerParams(['REMOTE_ADDR' => '172.18.0.2'])
            ->withHeader('CF-Connecting-IP', '203.0.113.50');

        $this->assertSame('203.0.113.50', $resolver->resolve($request));
    }

    public function testInvalidIpCandidateFallsBackToRemoteAddr(): void
    {
        $resolver = new ClientIpResolver(['127.0.0.1'], ['x-forwarded-for']);
        $request = (new Psr7Request('GET', '/'))
            ->withServerParams(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeader('X-Forwarded-For', 'malicious-string');

        $this->assertSame('127.0.0.1', $resolver->resolve($request));
    }

    public function testMatchesCidrLogic(): void
    {
        $resolver = new ClientIpResolver();
        $this->assertTrue($resolver->isTrustedProxy('127.0.0.1'));
        $this->assertTrue($resolver->isTrustedProxy('172.18.0.5'));
        $this->assertTrue($resolver->isTrustedProxy('10.20.30.40'));
        $this->assertFalse($resolver->isTrustedProxy('185.190.140.1'));
    }
}
