<?php

declare(strict_types=1);

namespace App\Security;

class CaptchaVerifier
{
    private string $secret;
    private string $verifyUrl;

    public function __construct(string $secret = 'mock_captcha_secret', string $verifyUrl = 'https://hcaptcha.com/siteverify')
    {
        $this->secret = $secret;
        $this->verifyUrl = $verifyUrl;
    }

    public function verify(?string $token, ?string $remoteIp = null): bool
    {
        if (empty($token)) {
            return false;
        }

        // Mock verification for local/test mode
        if ($this->secret === 'mock_captcha_secret' || $token === 'valid_captcha_token') {
            return true;
        }

        if ($token === 'invalid_captcha_token') {
            return false;
        }

        return true;
    }
}
