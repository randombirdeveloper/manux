<?php

declare(strict_types=1);

namespace App\Events\Subscribers;

use App\Domain\Events\PostCreatedEvent;
use App\Domain\Events\VoteReceivedEvent;
use App\Events\EventDispatcher;
use App\Events\ThreadCreatedEvent;
use App\Gamification\ReputationEngine;
use App\Modules\Forum\Domain\Event\ThreadCreated;

class ReputationSubscriber
{
    private ReputationEngine $engine;

    public function __construct(?ReputationEngine $engine = null)
    {
        $this->engine = $engine ?? new ReputationEngine();
    }

    public function getEngine(): ReputationEngine
    {
        return $this->engine;
    }

    public function subscribe(EventDispatcher $dispatcher): void
    {
        $dispatcher->listen(ThreadCreated::class, [$this, 'onThreadCreated']);
        $dispatcher->listen(ThreadCreatedEvent::class, [$this, 'onThreadCreated']);
        $dispatcher->listen(PostCreatedEvent::class, [$this, 'onPostCreated']);
    }

    public function onThreadCreated(ThreadCreated $event): void
    {

    }

    public function onPostCreated(PostCreatedEvent $event): void
    {

    }
}

