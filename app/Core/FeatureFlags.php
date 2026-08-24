<?php

declare(strict_types=1);

namespace App\Core;

class FeatureFlags
{
    private static array $flags = [
        'new_editor' => true,
        'graphql_api' => true,
        'ai_moderation' => false,
        'dark_mode_v2' => true,
    ];

    public static function isEnabled(string $flagName, ?int $userId = null): bool
    {
        if (!isset(self::$flags[$flagName])) {
            return false;
        }

        $value = self::$flags[$flagName];
        if (is_bool($value)) {
            return $value;
        }

        if (is_callable($value)) {
            return (bool)$value($userId);
        }

        return false;
    }

    public static function setFlag(string $flagName, bool|callable $value): void
    {
        self::$flags[$flagName] = $value;
    }
}

