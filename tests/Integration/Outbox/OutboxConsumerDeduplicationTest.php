<?php

declare(strict_types=1);

namespace Tests\Integration\Outbox;

use App\Cqrs\Outbox\OutboxProcessor;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\OutboxMessage;
use App\Domain\Enums\OutboxStatus;
use App\Events\EventDispatcher;
use App\Events\EventRegistry;
use App\Events\ThreadCreatedEvent;
use App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository;
use PHPUnit\Framework\TestCase;

class OutboxConsumerDeduplicationTest extends TestCase
{
    private Connection $connection;
    private DatabaseOutboxRepository $repository;
    private EventDispatcher $dispatcher;
    private EventRegistry $registry;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->repository = new DatabaseOutboxRepository($this->connection);
        $this->dispatcher = new EventDispatcher();
        $this->registry = new EventRegistry();
        $this->registry->register('thread.created', ThreadCreatedEvent::class);
    }

    public function testConsumerAcknowledgementAndDeduplication(): void
    {
        $tenantId = 'tenant_dedup';
        $eventId = 'evt_unique_1001';

        $this->assertFalse($this->repository->isConsumerAcked($tenantId, $eventId, 'SearchIndexSubscriber'));

        $recorded = $this->repository->recordConsumerAck($tenantId, $eventId, 'SearchIndexSubscriber');
        $this->assertTrue($recorded);

        $this->assertTrue($this->repository->isConsumerAcked($tenantId, $eventId, 'SearchIndexSubscriber'));
        $this->assertFalse($this->repository->isConsumerAcked('tenant_other', $eventId, 'SearchIndexSubscriber'));
    }

    public function testOutboxProcessorDoesNotDuplicateAcknowledgedConsumersOnRetry(): void
    {
        $callCount = 0;
        $this->dispatcher->listen(ThreadCreatedEvent::class, function (ThreadCreatedEvent $event) use (&$callCount) {
            $callCount++;
        });

        $msg = $this->repository->append('thread.created', [
            'thread_id' => 999,
            'title' => 'Deduplicated Thread',
            'user_id' => 1,
        ], 'tenant_prod');

        $processor = new OutboxProcessor($this->repository, $this->dispatcher, $this->registry);
        $processed = $processor->processPending(10, 'tenant_prod');

        $this->assertSame(1, $processed);
        $this->assertSame(1, $callCount);

        $this->repository->retry((int)$msg->id);

        $secondRun = $processor->processPending(10, 'tenant_prod');
        $this->assertSame(1, $secondRun);
        $this->assertSame(1, $callCount);
    }
}
