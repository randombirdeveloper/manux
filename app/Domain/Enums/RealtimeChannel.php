<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum RealtimeChannel: string
{
    case THREAD = 'threads.{id}';
    case CATEGORY = 'categories.{id}';
    case USER_NOTIFICATIONS = 'users.{id}.notifications';
    case CONVERSATION = 'conversations.{id}';
    case PRESENCE_FORUM = 'presence.forum';
    case SYSTEM_ANNOUNCEMENTS = 'system.announcements';

    public function resolve(int|string|null $id = null): string
    {
        if ($id === null) {
            return $this->value;
        }

        return str_replace('{id}', (string)$id, $this->value);
    }

    public static function values(): array
    {
        return array_map(static fn (self $case): string => $case->value, self::cases());
    }
}
