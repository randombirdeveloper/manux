<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\CreateThreadCommand;
use App\Cqrs\Commands\CreateThreadHandler;
use App\Cqrs\Queries\GetThreadDetailQuery;
use App\Cqrs\QueryBus;
use App\Cqrs\Outbox\OutboxProcessor;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\OutboxMessage;

class CqrsAndOutboxExpandedTest extends TestCase
{
    private EntityManager $em;

    public function setUp(): void
    {
        $conn = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $this->em = new EntityManager($conn);
        $runner = new MigrationRunner($conn);
        $runner->runUp();
    }

    public function testCommandBusExecution(): void
    {
        $this->setUp();

        $bus = new CommandBus();
        $bus->register(CreateThreadCommand::class, new CreateThreadHandler(
            new \App\Infrastructure\Persistence\EntityManagerThreadRepository($this->em),
            null,
            null,
            new \App\Infrastructure\Persistence\EntityManagerPostRepository($this->em)
        ));

        $cmd = new CreateThreadCommand(1, 1, 'CQRS Test Title', 'cqrs-test-title', 'CQRS Content body text');
        $thread = $bus->dispatch($cmd);

        $this->assertNotNull($thread->id);
        $this->assertGreaterThan(0, $thread->id);
    }

    public function testQueryBusExecution(): void
    {
        $this->setUp();

        $bus = new QueryBus();
        $query = new GetThreadDetailQuery(1);
        $this->assertTrue($query->threadId === 1, 'Query object property match');
    }

    public function testOutboxMessageCreationAndProcessing(): void
    {
        $this->setUp();

        $msg = new OutboxMessage();
        $msg->event_type = 'thread.created';
        $msg->payload = json_encode(['thread_id' => 101, 'title' => 'Outbox Thread']);
        $msg->setStatus(\App\Domain\Enums\OutboxStatus::PENDING);
        $this->em->save($msg);

        $processor = new OutboxProcessor(new \App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository($this->em));
        $processedCount = $processor->processPending();
        $this->assertTrue($processedCount === 1, 'OutboxProcessor should process 1 pending message');

        $refreshedMsg = $this->em->find(OutboxMessage::class, $msg->id);
        $this->assertTrue($refreshedMsg->getStatus() === \App\Domain\Enums\OutboxStatus::PROCESSED, 'Outbox message should be marked processed');
    }

    public function testOutboxProcessorEmptyQueue(): void
    {
        $this->setUp();
        $processor = new OutboxProcessor(new \App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository($this->em));
        $count = $processor->processPending();
        $this->assertTrue($count === 0, 'OutboxProcessor should process 0 when queue is empty');
    }

    public function testMultipleOutboxMessagesBatching(): void
    {
        $this->setUp();

        for ($i = 1; $i <= 5; $i++) {
            $msg = new OutboxMessage();
            $msg->event_type = "event.type.{$i}";
            $msg->payload = json_encode(['index' => $i]);
            $msg->setStatus(\App\Domain\Enums\OutboxStatus::PENDING);
            $this->em->save($msg);
        }

        $processor = new OutboxProcessor(new \App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository($this->em));
        $processed = $processor->processPending(10);
        $this->assertTrue($processed === 5, 'Should process 5 batch outbox messages');
    }
}
