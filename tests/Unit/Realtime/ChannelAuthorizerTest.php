<?php

declare(strict_types=1);

namespace Tests\Unit\Realtime;

use App\Realtime\ChannelAuthorizer;
use PHPUnit\Framework\TestCase;

final class ChannelAuthorizerTest extends TestCase
{
    public function testOwnerCanSubscribeToOwnNotificationTopic(): void
    {
        self::assertTrue(ChannelAuthorizer::authorize(42, 'user.42.notifications'));
        self::assertTrue(ChannelAuthorizer::authorize(42, 'private-user.42.notifications'));
        self::assertTrue(ChannelAuthorizer::authorize(42, 'private-user.42'));
    }

    public function testOtherUserCannotSubscribeToPrivateTopic(): void
    {
        self::assertFalse(ChannelAuthorizer::authorize(42, 'user.99.notifications'));
        self::assertFalse(ChannelAuthorizer::authorize(42, 'private-user.99.notifications'));
        self::assertFalse(ChannelAuthorizer::authorize(42, 'private-user.99'));
    }

    public function testPublicChannelAllowsAnyUser(): void
    {
        self::assertTrue(ChannelAuthorizer::authorize(42, 'public-discussion'));
        self::assertTrue(ChannelAuthorizer::authorize(0, 'public-discussion'));
    }

    public function testUnauthenticatedUserCannotAccessPrivateChannels(): void
    {
        self::assertFalse(ChannelAuthorizer::authorize(0, 'private-user.42'));
        self::assertFalse(ChannelAuthorizer::authorize(0, 'private-thread.1'));
        self::assertFalse(ChannelAuthorizer::authorize(0, 'presence-room.1'));
    }
}
