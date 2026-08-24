<?php

declare(strict_types=1);

namespace App\Realtime;

class PresenceTracker
{
    private static array $presenceMap = [];

    public static function join(string $channel, int|string $userId, array $userInfo = []): void
    {
        self::$presenceMap[$channel][$userId] = array_merge([
            'user_id' => $userId,
            'joined_at' => date('c'),
        ], $userInfo);
    }

    public static function leave(string $channel, int|string $userId): void
    {
        unset(self::$presenceMap[$channel][$userId]);
        if (empty(self::$presenceMap[$channel])) {
            unset(self::$presenceMap[$channel]);
        }
    }

    public static function getMembers(string $channel): array
    {
        return array_values(self::$presenceMap[$channel] ?? []);
    }

    public static function getMemberCount(string $channel): int
    {
        return count(self::$presenceMap[$channel] ?? []);
    }
}

