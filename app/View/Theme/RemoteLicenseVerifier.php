<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\Application\Contracts\HttpClientInterface;
use Throwable;

final class RemoteLicenseVerifier implements LicenseVerifierInterface
{
    public function __construct(
        private HttpClientInterface $httpClient,
        private string $verifyUrl
    ) {
    }

    public function verify(string $themeSlug, string $licenseKey): bool
    {
        $trimmedKey = trim($licenseKey);
        if ($trimmedKey === '' || $this->verifyUrl === '') {
            return false;
        }

        try {
            $payload = (string)json_encode([
                'theme' => $themeSlug,
                'license_key' => $trimmedKey,
            ], JSON_THROW_ON_ERROR);

            $response = $this->httpClient->request(
                'POST',
                $this->verifyUrl,
                [
                    'Content-Type: application/json',
                    'Accept: application/json',
                ],
                $payload,
                10
            );

            if (!$response->isSuccessful()) {
                return false;
            }

            $decoded = json_decode($response->body, true);
            if (!is_array($decoded)) {
                return false;
            }

            return (bool)($decoded['valid'] ?? false);
        } catch (Throwable) {
            return false;
        }
    }
}
