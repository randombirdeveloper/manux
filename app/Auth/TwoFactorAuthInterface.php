<?php

declare(strict_types=1);

namespace App\Auth;

interface TwoFactorAuthInterface
{
    public function generateSecret(int $length = 16): string;
    public function getQrCodeUrl(string $username, string $secret, string $issuer = 'EnterpriseForum'): string;
    public function verifyCode(string $secret, string $code, int $discrepancy = 1): bool;
    public function generateRecoveryCodes(int $count = 8): array;
}
