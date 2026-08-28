<?php

declare(strict_types=1);

namespace App\Security;

use App\Application\Contracts\HttpClientInterface;
use App\Exceptions\SecurityConfigurationException;

class CaptchaVerifier
{
    public function __construct(
        private readonly string $secret,
        private readonly string $verifyUrl,
        private readonly HttpClientInterface $httpClient
    ) {
        if (trim($this->secret) === '') {
            throw new SecurityConfigurationException(__('errors.captcha_secret_missing'));
        }

        if (filter_var($this->verifyUrl, FILTER_VALIDATE_URL) === false || parse_url($this->verifyUrl, PHP_URL_SCHEME) !== 'https') {
            throw new SecurityConfigurationException(__('errors.captcha_url_invalid'));
        }
    }

    public function verify(?string $token, ?string $remoteIp = null): bool
    {
        if (empty($token)) {
            return false;
        }

        $form = ['secret' => $this->secret, 'response' => $token];
        if ($remoteIp !== null && $remoteIp !== '') {
            $form['remoteip'] = $remoteIp;
        }

        $response = $this->httpClient->request(
            'POST',
            $this->verifyUrl,
            ['Content-Type: application/x-www-form-urlencoded'],
            http_build_query($form),
            5
        );
        if (!$response->isSuccessful()) {
            return false;
        }

        $payload = json_decode($response->body, true, 32, JSON_THROW_ON_ERROR);
        return is_array($payload) && ($payload['success'] ?? false) === true;
    }
}
