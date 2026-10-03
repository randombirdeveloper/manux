<?php

declare(strict_types=1);

namespace Tests\Unit\Theme;

use App\View\Theme\HmacLicenseVerifier;
use PHPUnit\Framework\TestCase;

final class HmacLicenseVerifierTest extends TestCase
{
    public function testRejectsEmptyKeys(): void
    {
        $verifier = new HmacLicenseVerifier('secret-test-key');

        self::assertFalse($verifier->verify('zenith', ''));
        self::assertFalse($verifier->verify('', 'valid-key-123456789'));
    }

    public function testVerifiesValidHmacSignedLicense(): void
    {
        $secret = 'test-secret-key-123';
        $verifier = new HmacLicenseVerifier($secret);

        $payload = 'license:zenith:tenant_1';
        $payloadB64 = base64_encode($payload);
        $expiry = (string)(time() + 86400);
        $signature = hash_hmac('sha256', $payloadB64 . '.' . $expiry, $secret);

        $licenseKey = "{$payloadB64}.{$expiry}.{$signature}";

        self::assertTrue($verifier->verify('zenith', $licenseKey));
    }

    public function testRejectsExpiredHmacLicense(): void
    {
        $secret = 'test-secret-key-123';
        $verifier = new HmacLicenseVerifier($secret);

        $payload = 'license:zenith:tenant_1';
        $payloadB64 = base64_encode($payload);
        $expiry = (string)(time() - 3600);
        $signature = hash_hmac('sha256', $payloadB64 . '.' . $expiry, $secret);

        $licenseKey = "{$payloadB64}.{$expiry}.{$signature}";

        self::assertFalse($verifier->verify('zenith', $licenseKey));
    }

    public function testRejectsTamperedSignature(): void
    {
        $secret = 'test-secret-key-123';
        $verifier = new HmacLicenseVerifier($secret);

        $payload = 'license:zenith:tenant_1';
        $payloadB64 = base64_encode($payload);
        $expiry = (string)(time() + 86400);
        $signature = hash_hmac('sha256', $payloadB64 . '.' . $expiry, 'wrong-secret');

        $licenseKey = "{$payloadB64}.{$expiry}.{$signature}";

        self::assertFalse($verifier->verify('zenith', $licenseKey));
    }
}
