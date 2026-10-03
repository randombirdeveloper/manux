<?php

declare(strict_types=1);

namespace App\Privacy;

final class AnonymizationService
{
    public function maskIp(string $ip): string
    {
        $trimmed = trim($ip);
        if ($trimmed === '') {
            return '';
        }

        if (filter_var($trimmed, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $parts = explode('.', $trimmed);
            if (count($parts) === 4) {
                $parts[3] = '0';
                return implode('.', $parts);
            }
        }

        if (filter_var($trimmed, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $parts = explode(':', $trimmed);
            if (count($parts) > 4) {
                return implode(':', array_slice($parts, 0, 4)) . '::';
            }
            return '::';
        }

        return '0.0.0.0';
    }

    public function maskEmail(string $email): string
    {
        $trimmed = trim($email);
        if ($trimmed === '' || !str_contains($trimmed, '@')) {
            return '***@privacy.local';
        }

        [$local, $domain] = explode('@', $trimmed, 2);
        $len = strlen($local);

        if ($len <= 2) {
            $maskedLocal = substr($local, 0, 1) . '*';
        } else {
            $maskedLocal = substr($local, 0, 1) . str_repeat('*', max(1, $len - 2)) . substr($local, -1);
        }

        return $maskedLocal . '@' . $domain;
    }

    public function generateAnonymizedUsername(int|string $userId): string
    {
        return 'deleted_user_' . (string)$userId;
    }

    public function generateAnonymizedEmail(int|string $userId): string
    {
        return 'deleted_' . (string)$userId . '@privacy.local';
    }

    public function redactContent(string $content, ?string $replacement = null): string
    {
        return $replacement ?? '[content redacted for privacy]';
    }

    public function sanitizeUserData(array $userData): array
    {
        $sensitiveKeys = [
            'password',
            'password_hash',
            'remember_token',
            'two_factor_secret',
            'two_factor_recovery_codes',
            'api_token',
            'auth_token',
            'session_token',
            'salt',
        ];

        foreach ($sensitiveKeys as $key) {
            unset($userData[$key]);
        }

        if (isset($userData['ip_address']) && is_string($userData['ip_address'])) {
            $userData['ip_address'] = $this->maskIp($userData['ip_address']);
        }

        if (isset($userData['last_login_ip']) && is_string($userData['last_login_ip'])) {
            $userData['last_login_ip'] = $this->maskIp($userData['last_login_ip']);
        }

        return $userData;
    }
}
