<?php

declare(strict_types=1);

namespace App\Auth;

use App\Plugins\TwoFactorAuthPlugin\Services\TwoFactorAuthService;

class TotpService
{
    private TwoFactorAuthService $service;

    public function __construct(?TwoFactorAuthService $service = null)
    {
        $this->service = $service ?? new TwoFactorAuthService();
    }

    public function generateSecret(): string
    {
        return $this->service->generateSecret();
    }

    public function getQrCodeUrl(string $company, string $holder, string $secret): string
    {
        $encodedCompany = rawurlencode($company);
        $encodedHolder = rawurlencode($holder);
        return sprintf(
            'otpauth://totp/%s:%s?secret=%s&issuer=%s',
            $encodedCompany,
            $encodedHolder,
            $secret,
            $encodedCompany
        );
    }

    public function verifyCode(string $secret, string $code): bool
    {
        return $this->service->verifyCode($secret, $code);
    }

    public function generateRecoveryCodes(): array
    {
        return $this->service->generateRecoveryCodes();
    }
}
