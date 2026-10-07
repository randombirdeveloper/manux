<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Core\Config;
use App\Infrastructure\Services\ServiceEndpointResolver;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ServiceEndpointResolverTest extends TestCase
{
    private ServiceEndpointResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resolver = new ServiceEndpointResolver();
    }

    public function testResolvesUniversalServiceEndpoints(): void
    {
        $githubAuth = $this->resolver->resolve('github.oauth_authorize_url');
        $this->assertSame('https://github.com/login/oauth/authorize', $githubAuth);

        $gravatar = $this->resolver->resolve('gravatar.base_url');
        $this->assertSame('https://www.gravatar.com/avatar', $gravatar);
    }

    public function testThrowsOnUnknownServiceKey(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Unknown external service endpoint 'unknown.service'.");
        $this->resolver->resolve('unknown.service');
    }

    public function testValidatesUrlSecurityAgainstSsrfAndInsecureHttp(): void
    {
        $this->assertFalse($this->resolver->validateUrlSecurity('http://insecure-site.com/api'));
        $this->assertFalse($this->resolver->validateUrlSecurity('https://localhost/api'));
        $this->assertFalse($this->resolver->validateUrlSecurity('https://127.0.0.1/api'));
        $this->assertFalse($this->resolver->validateUrlSecurity('https://10.0.0.1/api'));
        $this->assertFalse($this->resolver->validateUrlSecurity('https://169.254.169.254/latest/meta-data'));

        $this->assertTrue($this->resolver->validateUrlSecurity('https://api.github.com/user'));
        $this->assertTrue($this->resolver->validateUrlSecurity('https://discord.com/api/v10/users'));
    }

    public function testThrowsSecurityExceptionOnInsecureUrlResolution(): void
    {
        Config::set('services.insecure_test.url', 'http://malicious.com/api');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('failed security validation (SSRF / HTTPS check)');
        $this->resolver->resolve('insecure_test');
    }
}
