<?php

declare(strict_types=1);

namespace App\Auth;

class TwoFactorManager
{
    private DefaultTotpGateway $totpGateway;

    public function __construct(?DefaultTotpGateway $totpGateway = null)
    {
        $this->totpGateway = $totpGateway ?? new DefaultTotpGateway();
    }

    public function generateSecret(int $length = 16): string
    {
        return $this->totpGateway->generateSecret($length);
    }

    public function getQrCodeUrl(string $username, string $secret, string $issuer = 'EnterpriseForum'): string
    {
        $label = rawurlencode("{$issuer}:{$username}");
        $issuerEncoded = rawurlencode($issuer);
        return "otpauth://totp/{$label}?secret={$secret}&issuer={$issuerEncoded}";
    }

    public function verifyCode(string $secret, string $code, int $discrepancy = 1): bool
    {
        return $this->totpGateway->verifyCode($secret, $code, $discrepancy);
    }

    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = bin2hex(random_bytes(5));
        }
        return $codes;
    }
}
