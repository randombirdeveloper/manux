<?php

declare(strict_types=1);

namespace App\Monitoring\Tracing;

final class PiiScrubber
{
    private static array $sensitiveKeys = [
        'password',
        'password_confirmation',
        'password_hash',
        'token',
        'access_token',
        'refresh_token',
        'csrf_token',
        'api_key',
        'secret',
        'client_secret',
        'two_factor_secret',
        'authorization',
        'cookie',
        'session',
        'session_id',
        'cvv',
        'credit_card',
        'card_number',
        'private_key',
        'raw_body',
        'draft_content',
    ];

    public static function scrub(mixed $data): mixed
    {
        if (is_array($data)) {
            $cleaned = [];
            foreach ($data as $key => $val) {
                $lowerKey = strtolower((string)$key);
                if (in_array($lowerKey, self::$sensitiveKeys, true)) {
                    $cleaned[$key] = '[REDACTED]';
                } else {
                    $cleaned[$key] = self::scrub($val);
                }
            }
            return $cleaned;
        }

        if (is_string($data)) {
            return self::scrubString($data);
        }

        return $data;
    }

    public static function scrubString(string $input): string
    {
        $scrubbed = preg_replace(
            '/Bearer\s+[A-Za-z0-9\-_\.=]+/i',
            'Bearer [REDACTED]',
            $input
        ) ?? $input;

        $scrubbed = preg_replace_callback(
            '/[a-zA-Z0-9_\.\+-]+@[a-zA-Z0-9-]+\.[a-zA-Z0-9-\.]+/i',
            function (array $matches): string {
                $email = $matches[0];
                $parts = explode('@', $email, 2);
                if (count($parts) !== 2) {
                    return '[REDACTED_EMAIL]';
                }
                $user = $parts[0];
                $domain = $parts[1];
                $maskedUser = strlen($user) <= 2 ? $user[0] . '***' : $user[0] . '***' . substr($user, -1);
                $maskedDomain = strlen($domain) <= 4 ? '***' : $domain[0] . '***' . substr($domain, -3);
                return $maskedUser . '@' . $maskedDomain;
            },
            $scrubbed
        ) ?? $scrubbed;

        $scrubbed = preg_replace(
            '/\b(?:\d[ -]*?){13,16}\b/',
            '[REDACTED_CARD]',
            $scrubbed
        ) ?? $scrubbed;

        return $scrubbed;
    }
}
