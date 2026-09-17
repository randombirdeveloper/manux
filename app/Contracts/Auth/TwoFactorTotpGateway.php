<?php

declare(strict_types=1);

namespace App\Contracts\Auth;

interface TwoFactorTotpGateway
{
    public function generateSecret(int $length = 16): string;

    public function verifyCode(string $secret, string $code, int $discrepancy = 1): bool;

    public function generateRecoveryCodes(int $count = 8): array;
}
