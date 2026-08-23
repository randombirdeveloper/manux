<?php

declare(strict_types=1);

namespace App\Realtime;

use App\Domain\Entities\User;

class ChannelAuthorizer
{
    public static function authorize(User|int $user, string $channel): bool
    {
        $userId = $user instanceof User ? $user->id : $user;

        // Public channels are open to anyone
        if (!str_starts_with($channel, 'private-') && !str_starts_with($channel, 'presence-')) {
            return true;
        }

        // Private user channel: private-user.{id}
        if (preg_match('/^private-user\.(\d+)$/', $channel, $m)) {
            return (int)$m[1] === $userId;
        }

        // Private thread channel: private-thread.{id}
        if (str_starts_with($channel, 'private-thread.')) {
            return $userId > 0;
        }

        // Presence channel
        if (str_starts_with($channel, 'presence-')) {
            return $userId > 0;
        }

        return false;
    }
}
