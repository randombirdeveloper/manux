<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Auth\DefaultTotpGateway;
use App\Contracts\Auth\TwoFactorTotpGateway;
use PHPUnit\Framework\TestCase;

final class DefaultTotpGatewayTest extends TestCase
{
    public function testImplementsTwoFactorTotpGateway(): void
    {
        $gateway = new DefaultTotpGateway();
        self::assertInstanceOf(TwoFactorTotpGateway::class, $gateway);
    }

    public function testSecretGeneration(): void
    {
        $gateway = new DefaultTotpGateway();
        $secret = $gateway->generateSecret();
        self::assertSame(16, strlen($secret));

        $customSecret = $gateway->generateSecret(32);
        self::assertSame(32, strlen($customSecret));
    }

    public function testRecoveryCodesGeneration(): void
    {
        $gateway = new DefaultTotpGateway();
        $codes = $gateway->generateRecoveryCodes(8);
        self::assertCount(8, $codes);

        $customCodes = $gateway->generateRecoveryCodes(4);
        self::assertCount(4, $customCodes);
    }

    public function testVerifyCodeRejectsInvalidCodeFormat(): void
    {
        $gateway = new DefaultTotpGateway();
        $secret = $gateway->generateSecret();

        self::assertFalse($gateway->verifyCode($secret, 'abc'));
        self::assertFalse($gateway->verifyCode($secret, '12345'));
        self::assertFalse($gateway->verifyCode($secret, 'abcdef'));
    }
}
