<?php

declare(strict_types=1);

namespace App\Cqrs\Projections;

use Psr\SimpleCache\CacheInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Thread;
use App\Domain\Events\PostCreatedEvent;
use App\Events\ThreadCreatedEvent;

class ThreadProjectionHandler
{
    private EntityStoreInterface $em;
    private CacheInterface $cache;

    public function __construct(EntityStoreInterface $em, CacheInterface $cache)
    {
        $this->em = $em;
        $this->cache = $cache;
    }

    public function onThreadCreated(ThreadCreatedEvent $event): void
    {
        if (method_exists($this->cache, 'flushTags')) {
            $this->cache->flushTags(['threads', 'category_' . ($event->category_id ?? 0)]);
        }
    }

    public function onPostCreated(PostCreatedEvent $event): void
    {
        $thread = $this->em->find(Thread::class, $event->threadId);
        if ($thread instanceof Thread) {
            $thread->updated_at = date('Y-m-d H:i:s');
            $this->em->save($thread);
        }

        if (method_exists($this->cache, 'delete')) {
            $this->cache->delete('thread_' . $event->threadId);
        }
    }
}

