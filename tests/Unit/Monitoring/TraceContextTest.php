<?php

declare(strict_types=1);

namespace Tests\Unit\Monitoring;

use App\Core\Monitoring\TraceContext;
use PHPUnit\Framework\TestCase;

final class TraceContextTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        TraceContext::clear();
    }

    protected function tearDown(): void
    {
        TraceContext::clear();
        parent::tearDown();
    }

    public function testTraceAndRequestIdLifecycle(): void
    {
        $traceId = TraceContext::getTraceId();
        self::assertNotEmpty($traceId);
        self::assertSame($traceId, TraceContext::getTraceId());

        TraceContext::setTraceId('custom-trace-123');
        self::assertSame('custom-trace-123', TraceContext::getTraceId());

        TraceContext::setRequestId('req-456');
        self::assertSame('req-456', TraceContext::getRequestId());

        TraceContext::setTenantId('tenant_alpha');
        self::assertSame('tenant_alpha', TraceContext::getTenantId());

        TraceContext::clear();
        self::assertNotSame('custom-trace-123', TraceContext::getTraceId());
        self::assertSame('default', TraceContext::getTenantId());
    }

    public function testSanitizeForLoggingRedactsSensitiveKeys(): void
    {
        $payload = [
            'username' => 'alice',
            'password' => 'secret123',
            'token' => 'abc.def.ghi',
            'two_factor_secret' => 'base32secret',
            'nested' => [
                'email' => 'alice@example.com',
                'password_hash' => '$argon2id$...',
                'count' => 5,
            ],
        ];

        $sanitized = TraceContext::sanitizeForLogging($payload);

        self::assertSame('alice', $sanitized['username']);
        self::assertSame('[REDACTED]', $sanitized['password']);
        self::assertSame('[REDACTED]', $sanitized['token']);
        self::assertSame('[REDACTED]', $sanitized['two_factor_secret']);
        self::assertSame('alice@example.com', $sanitized['nested']['email']);
        self::assertSame('[REDACTED]', $sanitized['nested']['password_hash']);
        self::assertSame(5, $sanitized['nested']['count']);
    }
}
