<?php

declare(strict_types=1);

namespace Tests\Integration\Discovery;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Events\ThreadDeletedEvent;
use App\Modules\Discovery\Application\Service\FeedTopicFeatureIndexer;
use App\Modules\Discovery\Application\Subscriber\FeedIndexingEventSubscriber;
use PHPUnit\Framework\TestCase;

class FeedIndexingEventSubscriberIntegrationTest extends TestCase
{
    public function testOnThreadDeletedRemovesFromFeaturesAndSessionItems(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $pdo = $connection->getPdo();
        $pdo->exec('CREATE TABLE feed_topic_features (thread_id INT PRIMARY KEY, title TEXT)');
        $pdo->exec('CREATE TABLE feed_session_items (session_id TEXT, thread_id INT)');
        $pdo->exec('INSERT INTO feed_topic_features (thread_id, title) VALUES (77, "Sample")');
        $pdo->exec('INSERT INTO feed_session_items (session_id, thread_id) VALUES ("sess1", 77)');

        $em = new EntityManager($connection);
        $indexer = $this->createMock(FeedTopicFeatureIndexer::class);
        $subscriber = new FeedIndexingEventSubscriber($indexer, $em);

        $event = new ThreadDeletedEvent(77, 1);
        $subscriber->onThreadDeleted($event);

        $countFeat = (int)$pdo->query('SELECT COUNT(*) FROM feed_topic_features WHERE thread_id = 77')->fetchColumn();
        $countItems = (int)$pdo->query('SELECT COUNT(*) FROM feed_session_items WHERE thread_id = 77')->fetchColumn();

        self::assertSame(0, $countFeat);
        self::assertSame(0, $countItems);
    }
}
