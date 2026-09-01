<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Auth\TwoFactorManager;
use PHPUnit\Framework\TestCase;

class TwoFactorAuthTest extends TestCase
{
    private TwoFactorManager $totpManager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->totpManager = new TwoFactorManager();
    }

    public function testSecretGeneration(): void
    {
        $secret = $this->totpManager->generateSecret(16);
        $this->assertEquals(16, strlen($secret));
    }

    public function testQrCodeUrlGeneration(): void
    {
        $url = $this->totpManager->getQrCodeUrl('testuser', 'JBSWY3DPEHPK3PXP', 'TestApp');
        $this->assertStringContainsString('otpauth://totp/', $url);
        $this->assertStringContainsString('secret=JBSWY3DPEHPK3PXP', $url);
        $this->assertStringContainsString('issuer=TestApp', $url);
    }

    public function testRecoveryCodesGeneration(): void
    {
        $codes = $this->totpManager->generateRecoveryCodes(8);
        $this->assertCount(8, $codes);
        foreach ($codes as $code) {
            $this->assertEquals(10, strlen($code));
        }
    }
}
