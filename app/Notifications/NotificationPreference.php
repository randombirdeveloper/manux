<?php

declare(strict_types=1);

namespace App\Notifications;

class NotificationPreference
{
    private static array $userPreferences = [];

    public static function setPreference(int|string $userId, string $channel, bool $enabled): void
    {
        self::$userPreferences[$userId][$channel] = $enabled;
    }

    public static function isChannelEnabled(int|string $userId, string $channel): bool
    {
        return self::$userPreferences[$userId][$channel] ?? true; // enabled by default
    }

    public static function getPreferences(int|string $userId): array
    {
        return self::$userPreferences[$userId] ?? [
            'mail' => true,
            'database' => true,
            'broadcast' => true,
        ];
    }
}
