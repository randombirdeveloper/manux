<?php

declare(strict_types=1);

namespace App\Events\Subscribers;

use App\Domain\Events\PostCreatedEvent;
use App\Domain\Events\VoteReceivedEvent;
use App\Events\EventDispatcher;
use App\Events\ThreadCreatedEvent;
use App\Gamification\ReputationEngine;

class ReputationSubscriber
{
    public function __construct(
        private ?ReputationEngine $engine = null
    ) {
        $this->engine = $engine ?? new ReputationEngine();
    }

    public function subscribe(EventDispatcher $dispatcher): void
    {
        $dispatcher->listen(ThreadCreatedEvent::class, [$this, 'onThreadCreated']);
        $dispatcher->listen(PostCreatedEvent::class, [$this, 'onPostCreated']);
    }

    public function onThreadCreated(ThreadCreatedEvent $event): void
    {
        // Award reputation points for creating a thread
    }

    public function onPostCreated(PostCreatedEvent $event): void
    {
        // Award reputation points for creating a post
    }
}
