<?php

declare(strict_types=1);

namespace App\Core\Routing;

final class ApiLifecycleSchedule
{
    private static array $schedule = [
        'v1' => [
            'status' => 'deprecated',
            'deprecation_date' => '@1798761600',
            'sunset_date' => 'Sun, 01 Jan 2028 00:00:00 GMT',
            'successor' => '</api/v3/>; rel="successor-version"',
        ],
        'v2' => [
            'status' => 'deprecated',
            'deprecation_date' => '@1798761600',
            'sunset_date' => 'Sun, 01 Jan 2028 00:00:00 GMT',
            'successor' => '</api/v3/>; rel="successor-version"',
        ],
        'v3' => [
            'status' => 'active',
            'deprecation_date' => null,
            'sunset_date' => null,
            'successor' => null,
        ],
    ];

    public static function extractVersionFromUri(string $uri): ?string
    {
        if (preg_match('#/api/(v\d+)#', $uri, $matches)) {
            return $matches[1];
        }
        return null;
    }

    public static function getVersionInfo(string $version): ?array
    {
        return self::$schedule[$version] ?? null;
    }

    public static function isDeprecated(string $version): bool
    {
        $info = self::getVersionInfo($version);
        return $info !== null && $info['status'] === 'deprecated';
    }

    public static function getDeprecationHeader(string $version): ?string
    {
        $info = self::getVersionInfo($version);
        return $info['deprecation_date'] ?? null;
    }

    public static function getSunsetHeader(string $version): ?string
    {
        $info = self::getVersionInfo($version);
        return $info['sunset_date'] ?? null;
    }

    public static function getSuccessorLink(string $version): ?string
    {
        $info = self::getVersionInfo($version);
        return $info['successor'] ?? null;
    }
}
