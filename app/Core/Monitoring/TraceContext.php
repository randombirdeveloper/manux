<?php

declare(strict_types=1);

namespace App\Core\Monitoring;

final class TraceContext
{
    private static ?string $currentTraceId = null;
    private static ?string $currentRequestId = null;
    private static ?string $currentTenantId = 'default';

    public static function getTraceId(): string
    {
        if (self::$currentTraceId === null) {
            self::$currentTraceId = bin2hex(random_bytes(16));
        }
        return self::$currentTraceId;
    }

    public static function setTraceId(?string $traceId): void
    {
        self::$currentTraceId = $traceId !== null && trim($traceId) !== '' ? trim($traceId) : null;
    }

    public static function getRequestId(): string
    {
        if (self::$currentRequestId === null) {
            self::$currentRequestId = bin2hex(random_bytes(8));
        }
        return self::$currentRequestId;
    }

    public static function setRequestId(?string $requestId): void
    {
        self::$currentRequestId = $requestId !== null && trim($requestId) !== '' ? trim($requestId) : null;
    }

    public static function getTenantId(): string
    {
        return self::$currentTenantId ?? 'default';
    }

    public static function setTenantId(?string $tenantId): void
    {
        self::$currentTenantId = $tenantId !== null && trim($tenantId) !== '' ? trim($tenantId) : 'default';
    }

    public static function clear(): void
    {
        self::$currentTraceId = null;
        self::$currentRequestId = null;
        self::$currentTenantId = 'default';
    }

    public static function sanitizeForLogging(array $data): array
    {
        $sensitiveKeys = [
            'password', 'password_hash', 'token', 'access_token', 'refresh_token',
            'secret', 'two_factor_secret', 'authorization', 'cookie', 'session',
            'raw_body', 'draft_content', 'private_message',
        ];

        $cleaned = [];
        foreach ($data as $key => $val) {
            $lowerKey = strtolower((string)$key);
            if (in_array($lowerKey, $sensitiveKeys, true)) {
                $cleaned[$key] = '[REDACTED]';
            } elseif (is_array($val)) {
                $cleaned[$key] = self::sanitizeForLogging($val);
            } else {
                $cleaned[$key] = $val;
            }
        }

        return $cleaned;
    }
}
