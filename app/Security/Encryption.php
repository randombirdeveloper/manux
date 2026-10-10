<?php

declare(strict_types=1);

namespace App\Security;

use App\Exceptions\SecurityConfigurationException;

final class Encryption
{
    private const CIPHER = 'aes-256-gcm';

    public static function encrypt(string $value, ?string $key = null): string
    {
        $secret = self::resolveKey($key);
        $iv = random_bytes(12);
        $tag = '';

        $ciphertext = openssl_encrypt(
            $value,
            self::CIPHER,
            $secret,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            16
        );

        if ($ciphertext === false) {
            throw new \RuntimeException(__('errors.fatal_error'));
        }

        $payload = [
            'iv' => base64_encode($iv),
            'tag' => base64_encode($tag),
            'value' => base64_encode($ciphertext),
        ];

        return base64_encode((string)json_encode($payload, JSON_THROW_ON_ERROR));
    }

    public static function decrypt(string $payload, ?string $key = null): string
    {
        $secret = self::resolveKey($key);
        $decodedJson = base64_decode($payload, true);
        if ($decodedJson === false) {
            throw new \InvalidArgumentException(__('errors.bad_request'));
        }

        $data = json_decode($decodedJson, true);
        if (!is_array($data) || empty($data['iv']) || empty($data['tag']) || empty($data['value'])) {
            throw new \InvalidArgumentException(__('errors.bad_request'));
        }

        $iv = base64_decode((string)$data['iv'], true);
        $tag = base64_decode((string)$data['tag'], true);
        $ciphertext = base64_decode((string)$data['value'], true);

        if ($iv === false || $tag === false || $ciphertext === false) {
            throw new \InvalidArgumentException(__('errors.bad_request'));
        }

        $decrypted = openssl_decrypt(
            $ciphertext,
            self::CIPHER,
            $secret,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($decrypted === false) {
            throw new \RuntimeException(__('errors.csrf_token_mismatch'));
        }

        return $decrypted;
    }

    private static function resolveKey(?string $key): string
    {
        if ($key !== null && $key !== '') {
            return hash('sha256', $key, true);
        }

        $appKey = (string)($_ENV['APP_KEY'] ?? getenv('APP_KEY') ?: '');
        if (str_starts_with($appKey, 'base64:')) {
            $decoded = base64_decode(substr($appKey, 7), true);
            if ($decoded !== false && strlen($decoded) >= 32) {
                return substr($decoded, 0, 32);
            }
        }

        if (strlen($appKey) >= 32) {
            return substr($appKey, 0, 32);
        }

        $jwtSecret = (string)($_ENV['JWT_SECRET'] ?? getenv('JWT_SECRET') ?: '');
        if (strlen($jwtSecret) >= 32) {
            return hash('sha256', $jwtSecret, true);
        }

        throw new SecurityConfigurationException(__('errors.security_secret_missing'));
    }

    public static function deriveKey(string $purpose, ?string $key = null): string
    {
        $masterKey = self::resolveKey($key);
        return hash_hkdf('sha256', $masterKey, 32, $purpose);
    }
}
