<?php

declare(strict_types=1);

namespace App\Auth;

use App\Contracts\Auth\TwoFactorTotpGateway;

class TotpService
{
    private TwoFactorTotpGateway $gateway;

    public function __construct(?TwoFactorTotpGateway $gateway = null)
    {
        if ($gateway !== null) {
            $this->gateway = $gateway;
        } elseif (function_exists('app') && app()->has(TwoFactorTotpGateway::class)) {
            $this->gateway = app(TwoFactorTotpGateway::class);
        } else {
            $this->gateway = new DefaultTotpGateway();
        }
    }

    public function generateSecret(): string
    {
        return $this->gateway->generateSecret();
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
        return $this->gateway->verifyCode($secret, $code);
    }

    public function generateRecoveryCodes(): array
    {
        return $this->gateway->generateRecoveryCodes();
    }
}

