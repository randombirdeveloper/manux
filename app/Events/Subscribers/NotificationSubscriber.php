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
        $dispatcher->listen(\App\Domain\Events\PostReactedEvent::class, [$this, 'onPostReacted']);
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

    public function onPostReacted(\App\Domain\Events\PostReactedEvent $event): void
    {
        if ($event->authorId > 0 && $event->authorId !== $event->userId) {
            $this->notifications->notifyUser($event->authorId, 'post_reaction', [
                'post_id' => $event->postId,
                'reactor_id' => $event->userId,
                'reaction_type' => $event->reactionType,
                'thread_id' => $event->threadId,
            ]);
        }
    }
}

