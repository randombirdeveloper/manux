<?php

declare(strict_types=1);

namespace App\Security;

use App\Application\Contracts\CaptchaProviderInterface;
use App\Application\Contracts\HttpClientInterface;
use App\Exceptions\SecurityConfigurationException;

class CaptchaVerifier implements CaptchaProviderInterface
{
    private ?NativeCaptchaProvider $nativeProvider = null;

    public function __construct(
        private readonly string $secret,
        private readonly string $verifyUrl = 'native',
        private readonly ?HttpClientInterface $httpClient = null
    ) {
        if (trim($this->secret) === '') {
            throw new SecurityConfigurationException(__('errors.captcha_secret_missing'));
        }

        if (strtolower(trim($this->verifyUrl)) === 'native') {
            $this->nativeProvider = new NativeCaptchaProvider($this->secret);
            return;
        }

        if (filter_var($this->verifyUrl, FILTER_VALIDATE_URL) === false || parse_url($this->verifyUrl, PHP_URL_SCHEME) !== 'https') {
            throw new SecurityConfigurationException(__('errors.captcha_url_invalid'));
        }
    }

    public static function createNative(?string $secret = null): self
    {
        $resolvedSecret = $secret !== null && trim($secret) !== ''
            ? $secret
            : (string)($_ENV['APP_KEY'] ?? 'manux-default-captcha-secret-key-32b');

        return new self($resolvedSecret, 'native');
    }

    public function generateChallenge(?string $remoteIp = null): array
    {
        $native = $this->nativeProvider ?? new NativeCaptchaProvider($this->secret);
        return $native->generateChallenge($remoteIp);
    }

    public function verify(?string $token, ?string $remoteIp = null): bool
    {
        if (empty($token)) {
            return false;
        }

        if ($this->nativeProvider !== null) {
            return $this->nativeProvider->verify($token, $remoteIp);
        }

        if ($this->httpClient === null) {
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
