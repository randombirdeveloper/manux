<?php

declare(strict_types=1);

namespace Tests\Integration\Security;

use App\Auth\JwtManager;
use PHPUnit\Framework\TestCase;

final class JwtRevocationSecurityTest extends TestCase
{
    private string $secret = 'thisIsAVerySecureKeyForTestingPurposes32Chars!';

    public function testTokenContainsJtiAndValidatesNormally(): void
    {
        $jwt = new JwtManager($this->secret, 3600);
        $token = $jwt->generateToken(42, ['role' => 'member']);

        $payload = $jwt->validateToken($token);
        $this->assertIsArray($payload);
        $this->assertSame('42', $payload['sub']);
        $this->assertSame('member', $payload['role']);
        $this->assertArrayHasKey('jti', $payload);
        $this->assertNotEmpty($payload['jti']);
    }

    public function testRevokingJtiInvalidatesToken(): void
    {
        $jwt = new JwtManager($this->secret, 3600);
        $token = $jwt->generateToken(99, ['scope' => 'read']);

        $payload = $jwt->validateToken($token);
        $this->assertIsArray($payload);
        $jti = $payload['jti'];

        $this->assertFalse($jwt->isJtiRevoked($jti));

        $jwt->revokeJti($jti);

        $this->assertTrue($jwt->isJtiRevoked($jti));
        $this->assertNull($jwt->validateToken($token));
    }
}
