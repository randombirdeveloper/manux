<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Subscriber;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Events\ThreadDeletedEvent;
use App\Events\EventDispatcher;
use App\Modules\Discovery\Application\Service\FeedTopicFeatureIndexer;
use App\Modules\Forum\Domain\Event\ThreadCreated;
use Throwable;

class FeedIndexingEventSubscriber
{
    private FeedTopicFeatureIndexer $indexer;
    private EntityStoreInterface $em;

    public function __construct(?FeedTopicFeatureIndexer $indexer = null, ?EntityStoreInterface $em = null)
    {
        $this->em = $em ?? app(EntityStoreInterface::class);
        $this->indexer = $indexer ?? new FeedTopicFeatureIndexer($this->em);
    }

    public function subscribe(EventDispatcher $dispatcher): void
    {
        $dispatcher->listen(ThreadCreated::class, [$this, 'onThreadCreated']);
        $dispatcher->listen(ThreadDeletedEvent::class, [$this, 'onThreadDeleted']);
        if ((!function_exists('plugin_active') || plugin_active('blog')) && class_exists(\App\Plugins\BlogPlugin\Domain\Events\BlogPostPublishedEvent::class)) {
            $dispatcher->listen(\App\Plugins\BlogPlugin\Domain\Events\BlogPostPublishedEvent::class, [$this, 'onBlogPostPublished']);
        }
    }

    public function onThreadCreated(object $event): void
    {
        try {
            $tenantId = property_exists($event, 'tenant_id') && is_string($event->tenant_id)
                ? $event->tenant_id
                : 'default';
            $threadId = 0;
            if (property_exists($event, 'threadId')) {
                $threadId = (int)$event->threadId;
            } elseif (property_exists($event, 'thread_id')) {
                $threadId = (int)$event->thread_id;
            } elseif (property_exists($event, 'id')) {
                $threadId = (int)$event->id;
            }

            if ($threadId > 0) {
                $this->indexer->indexSingleThread($threadId, $tenantId);
            } else {
                $this->indexer->ensureTopicFeatures($tenantId);
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }
    }

    public function onThreadDeleted(object $event): void
    {
        try {
            $threadId = 0;
            if (property_exists($event, 'threadId')) {
                $threadId = (int)$event->threadId;
            } elseif (property_exists($event, 'thread_id')) {
                $threadId = (int)$event->thread_id;
            }
            if ($threadId > 0) {
                $this->em->query('feed_topic_features')->where('thread_id', $threadId)->delete();
                $this->em->query('feed_session_items')->where('thread_id', $threadId)->delete();
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }
    }

    public function onBlogPostPublished(object $event): void
    {
        try {
            $this->indexer->ensureTopicFeatures('default');
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }
    }
}
