<?php

declare(strict_types=1);

namespace App\Realtime;

use App\Application\Contracts\BroadcastPublisherInterface;
use App\Domain\Entities\User;
use App\Events\Hook;

class BroadcastManager
{
    public function __construct(private readonly BroadcastPublisherInterface $publisher = new DisabledBroadcastPublisher())
    {
    }

    public function publish(string $topic, array $data): bool
    {
        Hook::doAction('broadcast.before_publish', $topic, $data);
        return $this->publisher->publish($topic, $data);
    }

    public function isEnabled(): bool
    {
        return $this->publisher->isEnabled();
    }

    public function authorizeChannel(User|int $user, string $channel): bool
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
