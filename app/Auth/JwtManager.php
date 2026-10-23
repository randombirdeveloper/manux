<?php

declare(strict_types=1);

namespace App\Auth;

use App\Exceptions\SecurityConfigurationException;

class JwtManager
{
    private string $secret;
    private int $ttl;

    public function __construct(?string $secret = null, int $ttl = 86400)
    {
        $resolvedSecret = $secret ?? (string)($_ENV['JWT_SECRET'] ?? '');
        $insecurePlaceholders = [
            'aVerySecretJwtSigningKey32CharsLong!',
            'your-32-character-secret-key-here',
            'change-this-to-a-secure-random-key',
        ];
        $appEnv = strtolower((string)($_ENV['APP_ENV'] ?? 'production'));
        $isNonTesting = !in_array($appEnv, ['testing', 'test'], true);
        if (strlen($resolvedSecret) < 32 || ($isNonTesting && in_array($resolvedSecret, $insecurePlaceholders, true))) {
            throw new SecurityConfigurationException(__('errors.security_secret_missing'));
        }

        $this->secret = $resolvedSecret;
        $this->ttl = $ttl;
    }

    private static array $localBlacklist = [];

    public function generateToken(int|string $userId, array $claims = []): string
    {
        $header = json_encode(['alg' => 'HS256', 'typ' => 'JWT']);
        $payload = json_encode(array_merge([
            'jti' => bin2hex(random_bytes(16)),
            'sub' => (string)$userId,
            'iat' => time(),
            'exp' => time() + $this->ttl,
        ], $claims));

        $base64UrlHeader = $this->base64UrlEncode((string)$header);
        $base64UrlPayload = $this->base64UrlEncode((string)$payload);

        $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, $this->secret, true);
        $base64UrlSignature = $this->base64UrlEncode($signature);

        return $base64UrlHeader . "." . $base64UrlPayload . "." . $base64UrlSignature;
    }

    public function validateToken(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$base64UrlHeader, $base64UrlPayload, $base64UrlSignature] = $parts;

        $signature = hash_hmac('sha256', $base64UrlHeader . "." . $base64UrlPayload, $this->secret, true);
        $expectedSignature = $this->base64UrlEncode($signature);

        if (!hash_equals($expectedSignature, $base64UrlSignature)) {
            return null;
        }

        $payload = json_decode($this->base64UrlDecode($base64UrlPayload), true);
        if (!$payload || !isset($payload['exp']) || $payload['exp'] < time()) {
            return null;
        }

        if (isset($payload['jti']) && is_string($payload['jti']) && $this->isJtiRevoked($payload['jti'])) {
            return null;
        }

        return $payload;
    }

    public function revokeJti(string $jti, ?int $ttl = null): void
    {
        $effectiveTtl = $ttl ?? $this->ttl;
        self::$localBlacklist[$jti] = time() + $effectiveTtl;

        if (function_exists('app') && app()->has(\Psr\SimpleCache\CacheInterface::class)) {
            try {
                $cache = app(\Psr\SimpleCache\CacheInterface::class);
                $cache->set('jwt_revoked_' . $jti, 1, max(1, $effectiveTtl));
            } catch (\Throwable) {
                self::$localBlacklist[$jti] = time() + $effectiveTtl;
            }
        }
    }

    public function isJtiRevoked(string $jti): bool
    {
        if (isset(self::$localBlacklist[$jti])) {
            if (self::$localBlacklist[$jti] > time()) {
                return true;
            }
            unset(self::$localBlacklist[$jti]);
        }

        if (function_exists('app') && app()->has(\Psr\SimpleCache\CacheInterface::class)) {
            try {
                $cache = app(\Psr\SimpleCache\CacheInterface::class);
                return (bool)$cache->get('jwt_revoked_' . $jti);
            } catch (\Throwable $e) {
                if (function_exists('app') && app()->has(\Psr\Log\LoggerInterface::class)) {
                    app(\Psr\Log\LoggerInterface::class)->error(__('errors.internal_error'), ['exception' => $e->getMessage()]);
                }
                return true;
            }
        }

        return false;
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $data): string
    {
        return base64_decode(strtr($data, '-_', '+/') . str_repeat('=', (4 - strlen($data) % 4) % 4));
    }
}
