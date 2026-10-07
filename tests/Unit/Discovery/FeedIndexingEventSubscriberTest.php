<?php

declare(strict_types=1);

namespace Tests\Unit\Discovery;

use App\Domain\Events\ThreadDeletedEvent;
use App\Events\EventDispatcher;
use App\Events\ThreadCreatedEvent;
use App\Modules\Discovery\Application\Service\FeedTopicFeatureIndexer;
use App\Modules\Discovery\Application\Subscriber\FeedIndexingEventSubscriber;
use App\Modules\Forum\Domain\Event\ThreadCreated;
use PHPUnit\Framework\TestCase;

class FeedIndexingEventSubscriberTest extends TestCase
{
    public function testSubscribesToExpectedEvents(): void
    {
        $dispatcher = new EventDispatcher();
        $indexer = $this->createMock(FeedTopicFeatureIndexer::class);
        $subscriber = new FeedIndexingEventSubscriber($indexer);

        $subscriber->subscribe($dispatcher);

        $reflection = new \ReflectionClass($dispatcher);
        $listenersProperty = $reflection->getProperty('listeners');
        $listenersProperty->setAccessible(true);
        $listeners = $listenersProperty->getValue($dispatcher);

        self::assertArrayHasKey(ThreadCreated::class, $listeners);
        self::assertArrayHasKey(ThreadCreatedEvent::class, $listeners);
        self::assertArrayHasKey(ThreadDeletedEvent::class, $listeners);
    }

    public function testOnThreadCreatedCallsIndexerWithTenantId(): void
    {
        $indexer = $this->createMock(FeedTopicFeatureIndexer::class);
        $indexer->expects(self::once())
            ->method('indexSingleThread')
            ->with(123, 'tenant_alpha');

        $subscriber = new FeedIndexingEventSubscriber($indexer);

        $event = new class () {
            public string $tenant_id = 'tenant_alpha';
            public int $thread_id = 123;
        };

        $subscriber->onThreadCreated($event);
    }

    public function testOnThreadCreatedWithoutThreadIdCallsEnsureTopicFeatures(): void
    {
        $indexer = $this->createMock(FeedTopicFeatureIndexer::class);
        $indexer->expects(self::once())
            ->method('ensureTopicFeatures')
            ->with('tenant_alpha');

        $subscriber = new FeedIndexingEventSubscriber($indexer);

        $event = new class () {
            public string $tenant_id = 'tenant_alpha';
        };

        $subscriber->onThreadCreated($event);
    }

    public function testOnBlogPostPublishedCallsIndexer(): void
    {
        $indexer = $this->createMock(FeedTopicFeatureIndexer::class);
        $indexer->expects(self::once())
            ->method('ensureTopicFeatures')
            ->with('default');

        $subscriber = new FeedIndexingEventSubscriber($indexer);

        $event = new class () {
            public int $postId = 99;
        };

        $subscriber->onBlogPostPublished($event);
    }
}
