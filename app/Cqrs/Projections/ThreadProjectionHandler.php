<?php

declare(strict_types=1);

namespace App\Cqrs\Projections;

use Psr\SimpleCache\CacheInterface;
use App\Domain\Entities\Thread;
use App\Domain\Events\PostCreatedEvent;
use App\Modules\Forum\Domain\Event\ThreadCreated;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;

class ThreadProjectionHandler
{
    private ThreadRepositoryInterface $threads;
    private CacheInterface $cache;

    public function __construct(ThreadRepositoryInterface $threads, CacheInterface $cache)
    {
        $this->threads = $threads;
        $this->cache = $cache;
    }

    public function onThreadCreated(ThreadCreated $event): void
    {
        if (method_exists($this->cache, 'flushTags')) {
            $this->cache->flushTags(['threads', 'category_' . $event->category_id]);
        }
    }

    public function onPostCreated(PostCreatedEvent $event): void
    {
        $thread = $this->threads->find($event->threadId);
        if ($thread instanceof Thread) {
            $thread->updated_at = date('Y-m-d H:i:s');
            $this->threads->save($thread);
        }

        $this->cache->delete('thread_' . $event->threadId);
    }
}
