<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Domain\Events\PostCreatedEvent;
use App\Domain\Events\UserBannedEvent;

class DummyNotificationManager extends \App\Notifications\NotificationManager
{
    public array $sent = [];

    public function notifyUser(int $userId, string $type, array $data = []): bool
    {
        $this->sent[] = ['userId' => $userId, 'type' => $type, 'data' => $data];
        return true;
    }
}

class DomainEventsTest extends TestCase
{
    public function testDomainEventDispatchingAndSubscribers(): void
    {
        $dispatcher = new \App\Events\EventDispatcher();
        $dummyNotification = new DummyNotificationManager();

        $subscriber = new \App\Events\Subscribers\NotificationSubscriber($dummyNotification);
        $subscriber->subscribe($dispatcher);

        $event = new PostCreatedEvent(10, 1, 5, 'Hello world post content');
        $dispatcher->dispatch($event);

        $this->assertTrue(count($dummyNotification->sent) === 1, 'One notification should be sent');
        $this->assertTrue($dummyNotification->sent[0]['type'] === 'post_created', 'Notification type match');
        $this->assertTrue($dummyNotification->sent[0]['userId'] === 5, 'Notification userId match');

        $banEvent = new UserBannedEvent(5, 1, 'Spamming');
        $dispatcher->dispatch($banEvent);

        $this->assertTrue(count($dummyNotification->sent) === 2, 'Two notifications should be sent');
        $this->assertTrue($dummyNotification->sent[1]['type'] === 'user_banned', 'Ban notification type match');
    }
}
