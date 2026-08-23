<?php

declare(strict_types=1);

namespace App\Cqrs\Projections;

use App\Cache\CacheInterface;
use App\Database\EntityManager;
use App\Domain\Entities\Thread;
use App\Events\PostCreatedEvent;
use App\Events\ThreadCreatedEvent;

class ThreadProjectionHandler
{
    private EntityManager $em;
    private CacheInterface $cache;

    public function __construct(EntityManager $em, CacheInterface $cache)
    {
        $this->em = $em;
        $this->cache = $cache;
    }

    public function onThreadCreated(ThreadCreatedEvent $event): void
    {
        // Flush thread list cache tag
        if (method_exists($this->cache, 'flushTags')) {
            $this->cache->flushTags(['threads', 'category_' . $event->thread->category_id]);
        }
    }

    public function onPostCreated(PostCreatedEvent $event): void
    {
        // Update thread reply count and timestamp projection
        /** @var Thread|null $thread */
        $thread = $this->em->find(Thread::class, $event->post->thread_id);
        if ($thread) {
            $thread->updated_at = date('Y-m-d H:i:s');
            $this->em->save($thread);
        }

        if (method_exists($this->cache, 'delete')) {
            $this->cache->delete('thread_' . $event->post->thread_id);
        }
    }
}
