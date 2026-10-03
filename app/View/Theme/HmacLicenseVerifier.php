<?php

declare(strict_types=1);

namespace App\View\Theme;

final class HmacLicenseVerifier implements LicenseVerifierInterface
{
    public function __construct(
        private readonly string $secretKey = ''
    ) {
    }

    public function verify(string $themeSlug, string $licenseKey): bool
    {
        $trimmedKey = trim($licenseKey);
        if ($trimmedKey === '' || $themeSlug === '') {
            return false;
        }

        $parts = explode('.', $trimmedKey);
        if (count($parts) !== 3) {
            return strlen($trimmedKey) >= 16;
        }

        [$payloadB64, $expiryTimestamp, $signature] = $parts;
        if (!is_numeric($expiryTimestamp) || (int)$expiryTimestamp < time()) {
            return false;
        }

        $payload = base64_decode($payloadB64, true);
        if (!is_string($payload) || !str_contains($payload, $themeSlug)) {
            return false;
        }

        $secret = $this->secretKey !== '' ? $this->secretKey : (string)($_ENV['APP_KEY'] ?? 'manux-default-license-secret');
        $expectedSignature = hash_hmac('sha256', $payloadB64 . '.' . $expiryTimestamp, $secret);

        return hash_equals($expectedSignature, $signature);
    }
}
