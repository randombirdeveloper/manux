<?php

declare(strict_types=1);

namespace App\Realtime;

use App\Domain\Entities\User;

class ChannelAuthorizer
{
    public static function authorize(User|int $user, string $channel): bool
    {
        $userId = $user instanceof User ? $user->id : $user;

        if (preg_match('/^(?:private-)?user\.(\d+)(?:\.notifications)?$/', $channel, $m)) {
            return (int)$m[1] === $userId && $userId > 0;
        }

        if (!str_starts_with($channel, 'private-') && !str_starts_with($channel, 'presence-')) {
            return true;
        }

        if (str_starts_with($channel, 'private-thread.')) {
            return $userId > 0;
        }

        if (str_starts_with($channel, 'presence-')) {
            return $userId > 0;
        }

        return false;
    }
}

