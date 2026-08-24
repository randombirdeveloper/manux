<?php

declare(strict_types=1);

namespace App\Auth;

use App\Core\Config;
use App\Exceptions\UnauthorizedException;

class JwtManager
{
    private string $secret;
    private int $ttl;

    public function __construct(?string $secret = null, int $ttl = 86400)
    {
        $resolvedSecret = $secret ?? Config::get('app.jwt_secret', $_ENV['JWT_SECRET'] ?? 'default_jwt_secret_key_change_in_prod');
        if (empty($resolvedSecret)) {
            throw new UnauthorizedException(__('errors.unauthorized'));
        }

        $this->secret = $resolvedSecret;
        $this->ttl = $ttl;
    }

    public function generateToken(int|string $userId, array $claims = []): string
    {
        $header = json_encode(['alg' => 'HS256', 'typ' => 'JWT']);
        $payload = json_encode(array_merge([
            'sub' => (string)$userId,
            'iat' => time(),
            'exp' => time() + $this->ttl,
        ], $claims));

        $base64UrlHeader = $this->base64UrlEncode($header);
        $base64UrlPayload = $this->base64UrlEncode($payload);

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

        return $payload;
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

