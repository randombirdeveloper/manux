<?php

declare(strict_types=1);

namespace App\Events\Subscribers;

use App\Domain\Events\PostCreatedEvent;
use App\Domain\Events\UserBannedEvent;
use App\Events\EventDispatcher;
use App\Notifications\NotificationManager;

class NotificationSubscriber
{
    private NotificationManager $notifications;

    public function __construct(?NotificationManager $notifications = null)
    {
        $this->notifications = $notifications ?? new NotificationManager();
    }

    public function subscribe(EventDispatcher $dispatcher): void
    {
        $dispatcher->listen(PostCreatedEvent::class, [$this, 'onPostCreated']);
        $dispatcher->listen(UserBannedEvent::class, [$this, 'onUserBanned']);
    }

    public function onPostCreated(PostCreatedEvent $event): void
    {
        $this->notifications->notifyUser($event->userId, 'post_created', [
            'post_id' => $event->postId,
            'thread_id' => $event->threadId,
        ]);
    }

    public function onUserBanned(UserBannedEvent $event): void
    {
        $this->notifications->notifyUser($event->userId, 'user_banned', [
            'reason' => $event->reason,
        ]);
    }
}

