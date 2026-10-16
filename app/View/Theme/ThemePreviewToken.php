<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\Core\Config;
use App\Security\PathSanitizer;
use InvalidArgumentException;

final class ThemePreviewToken
{
    private string $secret;

    public function __construct(?string $secret = null)
    {
        $configured = $secret ?? (string)Config::get('security.app_key', '');
        $this->secret = $configured !== '' ? $configured : 'manux-theme-v5-preview-secret';
    }

    public function sign(string $theme, int $ttlSeconds = 1800, string $subject = ''): string
    {
        $slug = PathSanitizer::sanitizeFilename($theme);
        if ($slug === '') {
            throw new InvalidArgumentException(__('theme.v5.preview_invalid'));
        }
        $payload = [
            'theme' => $slug,
            'sub' => $subject,
            'exp' => time() + $ttlSeconds,
        ];
        $encoded = rtrim(strtr(base64_encode((string)json_encode($payload, JSON_UNESCAPED_SLASHES)), '+/', '-_'), '=');
        $signature = hash_hmac('sha256', $encoded, $this->secret);
        return $encoded . '.' . $signature;
    }

    public function verify(string $token, string $subject = ''): ?string
    {
        $parts = explode('.', trim($token), 2);
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            return null;
        }
        [$encoded, $signature] = $parts;
        $expected = hash_hmac('sha256', $encoded, $this->secret);
        if (!hash_equals($expected, $signature)) {
            return null;
        }
        $decoded = base64_decode(strtr($encoded, '-_', '+/'), true);
        $payload = is_string($decoded) ? json_decode($decoded, true) : null;
        if (!is_array($payload)) {
            return null;
        }
        if ((int)($payload['exp'] ?? 0) < time()) {
            return null;
        }
        if ($subject !== '' && (string)($payload['sub'] ?? '') !== $subject) {
            return null;
        }
        $slug = PathSanitizer::sanitizeFilename((string)($payload['theme'] ?? ''));
        return $slug !== '' ? $slug : null;
    }
}
