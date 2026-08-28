<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Domain\Entities\User;
use App\Realtime\BroadcastManager;
use App\Realtime\ChannelAuthorizer;
use App\Realtime\PresenceTracker;

class RealtimeChannelAndPresenceTest extends TestCase
{
    public function testChannelAuthorizer(): void
    {
        $user = new User();
        $user->id = 15;

        $this->assertTrue(ChannelAuthorizer::authorize($user, 'public-notifications') === true, 'Public channel is accessible to anyone');
        $this->assertTrue(ChannelAuthorizer::authorize($user, 'private-user.15') === true, 'User 15 can access private-user.15');
        $this->assertTrue(ChannelAuthorizer::authorize($user, 'private-user.99') === false, 'User 15 cannot access private-user.99');
    }

    public function testPresenceTrackerAndBroadcastManager(): void
    {
        $bm = new BroadcastManager();
        $channel = 'presence-thread.4';

        $bm->joinPresence($channel, 101, ['name' => 'Alice']);
        $bm->joinPresence($channel, 102, ['name' => 'Bob']);

        $this->assertTrue(PresenceTracker::getMemberCount($channel) === 2, 'Presence count should be 2');
        $this->assertTrue(count($bm->getOnlineUsers($channel)) === 2, 'Online users count via BroadcastManager should be 2');

        $bm->leavePresence($channel, 101);
        $this->assertTrue(PresenceTracker::getMemberCount($channel) === 1, 'Presence count should be 1 after Alice leaves');
    }
}
