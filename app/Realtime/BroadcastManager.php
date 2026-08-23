<?php

declare(strict_types=1);

namespace App\Realtime;

use App\Events\Hook;

class BroadcastManager
{
    private MercureDriver $mercure;

    public function __construct(?MercureDriver $mercure = null)
    {
        $this->mercure = $mercure ?? new MercureDriver();
    }

    public function publish(string $topic, array $data): bool
    {
        Hook::doAction('broadcast.before_publish', $topic, $data);
        return $this->mercure->publish($topic, $data);
    }

    public function authorizeChannel(object|int $user, string $channel): bool
    {
        return ChannelAuthorizer::authorize($user, $channel);
    }

    public function joinPresence(string $channel, int|string $userId, array $userInfo = []): void
    {
        PresenceTracker::join($channel, $userId, $userInfo);
        $this->publish($channel, [
            'event' => 'member_joined',
            'user_id' => $userId,
            'members' => PresenceTracker::getMembers($channel),
        ]);
    }

    public function leavePresence(string $channel, int|string $userId): void
    {
        PresenceTracker::leave($channel, $userId);
        $this->publish($channel, [
            'event' => 'member_left',
            'user_id' => $userId,
            'members' => PresenceTracker::getMembers($channel),
        ]);
    }

    public function getOnlineUsers(string $channel): array
    {
        return PresenceTracker::getMembers($channel);
    }
}

