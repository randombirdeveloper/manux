<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

final class NetworkSecurityPolicy
{
    public const SCHEME_HTTPS = 'https';
    public const SCHEME_HTTP = 'http';

    public const LOCAL_HOST_NAMES = [
        'localhost',
        '127.0.0.1',
        '::1',
    ];

    public const LOCAL_HOST_SUFFIXES = [
        '.test',
        '.local',
        '.localhost',
    ];

    public const BLOCKED_METADATA_HOSTS = [
        'localhost',
        'metadata.google.internal',
        '169.254.169.254',
    ];

    public static function isLocalHost(string $host): bool
    {
        $normalized = strtolower(trim($host));

        if (in_array($normalized, self::LOCAL_HOST_NAMES, true)) {
            return true;
        }

        foreach (self::LOCAL_HOST_SUFFIXES as $suffix) {
            if (str_ends_with($normalized, $suffix)) {
                return true;
            }
        }

        return false;
    }

    public static function isBlockedMetadataHost(string $host): bool
    {
        $normalized = strtolower(trim($host));
        return in_array($normalized, self::BLOCKED_METADATA_HOSTS, true);
    }

    public static function isPrivateOrReservedHost(string $host): bool
    {
        if (self::isBlockedMetadataHost($host)) {
            return true;
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return !filter_var(
                $host,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            );
        }

        $ip = gethostbyname($host);
        if ($ip !== $host && filter_var($ip, FILTER_VALIDATE_IP)) {
            return !filter_var(
                $ip,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            );
        }

        return false;
    }
}
