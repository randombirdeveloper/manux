<?php

declare(strict_types=1);

namespace Tests\Unit\Privacy;

use App\Privacy\AnonymizationService;
use PHPUnit\Framework\TestCase;

final class AnonymizationServiceTest extends TestCase
{
    private AnonymizationService $anonymizer;

    protected function setUp(): void
    {
        $this->anonymizer = new AnonymizationService();
    }

    public function testMaskIpv4(): void
    {
        self::assertSame('192.168.1.0', $this->anonymizer->maskIp('192.168.1.45'));
        self::assertSame('10.0.0.0', $this->anonymizer->maskIp('10.0.0.1'));
        self::assertSame('', $this->anonymizer->maskIp(''));
        self::assertSame('0.0.0.0', $this->anonymizer->maskIp('invalid-ip'));
    }

    public function testMaskIpv6(): void
    {
        $masked = $this->anonymizer->maskIp('2001:0db8:85a3:0000:0000:8a2e:0370:7334');
        self::assertSame('2001:0db8:85a3:0000::', $masked);
    }

    public function testMaskEmail(): void
    {
        self::assertSame('j******e@example.com', $this->anonymizer->maskEmail('john.doe@example.com'));
        self::assertSame('a*@example.com', $this->anonymizer->maskEmail('ab@example.com'));
        self::assertSame('***@privacy.local', $this->anonymizer->maskEmail('invalid-email'));
    }

    public function testGenerateAnonymizedIdentifiers(): void
    {
        self::assertSame('deleted_user_42', $this->anonymizer->generateAnonymizedUsername(42));
        self::assertSame('deleted_42@privacy.local', $this->anonymizer->generateAnonymizedEmail(42));
    }

    public function testRedactContent(): void
    {
        self::assertSame('[content redacted for privacy]', $this->anonymizer->redactContent('Secret sensitive message'));
        self::assertSame('[custom]', $this->anonymizer->redactContent('Secret', '[custom]'));
    }

    public function testSanitizeUserData(): void
    {
        $raw = [
            'id' => 10,
            'username' => 'alice',
            'email' => 'alice@example.com',
            'password' => 'secret_plain',
            'password_hash' => '$2y$10$hashed',
            'two_factor_secret' => 'base32secret',
            'remember_token' => 'token123',
            'ip_address' => '192.168.1.100',
        ];

        $sanitized = $this->anonymizer->sanitizeUserData($raw);

        self::assertSame(10, $sanitized['id']);
        self::assertSame('alice', $sanitized['username']);
        self::assertSame('alice@example.com', $sanitized['email']);
        self::assertArrayNotHasKey('password', $sanitized);
        self::assertArrayNotHasKey('password_hash', $sanitized);
        self::assertArrayNotHasKey('two_factor_secret', $sanitized);
        self::assertArrayNotHasKey('remember_token', $sanitized);
        self::assertSame('192.168.1.0', $sanitized['ip_address']);
    }
}
