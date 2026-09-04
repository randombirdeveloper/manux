<?php

declare(strict_types=1);

namespace App\Events\Subscribers;

use App\Events\EventDispatcher;
use App\Events\ThreadCreatedEvent;
use App\Modules\Forum\Domain\Event\ThreadCreated;
use App\Search\SearchManager;

class SearchIndexSubscriber
{
    private SearchManager $search;

    public function __construct(?SearchManager $search = null)
    {
        $this->search = $search ?? new SearchManager();
    }

    public function subscribe(EventDispatcher $dispatcher): void
    {
        $dispatcher->listen(ThreadCreated::class, [$this, 'onThreadCreated']);
        $dispatcher->listen(ThreadCreatedEvent::class, [$this, 'onThreadCreated']);
    }

    public function onThreadCreated(ThreadCreated $event): void
    {
        $this->search->indexThread([
            'id' => $event->thread_id,
            'title' => $event->title,
            'slug' => $event->slug,
            'user_id' => $event->user_id,
        ]);
    }
}

