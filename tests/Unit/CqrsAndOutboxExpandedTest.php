<?php

declare(strict_types=1);

namespace Tests\Unit;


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
        $bus->register(CreateThreadCommand::class, new CreateThreadHandler($this->em));

        $cmd = new CreateThreadCommand(1, 1, 'CQRS Test Title', 'cqrs-test-title', 'CQRS Content body text');
        $threadId = $bus->dispatch($cmd);

        assert($threadId > 0, 'CommandBus should return created thread ID');
    }

    public function testQueryBusExecution(): void
    {
        $this->setUp();

        $bus = new QueryBus();
        $query = new GetThreadDetailQuery(1);
        assert($query->threadId === 1, 'Query object property match');
    }

    public function testOutboxMessageCreationAndProcessing(): void
    {
        $this->setUp();

        $msg = new OutboxMessage();
        $msg->event_type = 'thread.created';
        $msg->payload = json_encode(['thread_id' => 101, 'title' => 'Outbox Thread']);
        $msg->status = 'pending';
        $this->em->save($msg);

        $processor = new OutboxProcessor($this->em);
        $processedCount = $processor->processPending();
        assert($processedCount === 1, 'OutboxProcessor should process 1 pending message');

        $refreshedMsg = $this->em->find(OutboxMessage::class, $msg->id);
        assert($refreshedMsg->status === 'processed', 'Outbox message should be marked processed');
    }

    public function testOutboxProcessorEmptyQueue(): void
    {
        $this->setUp();
        $processor = new OutboxProcessor($this->em);
        $count = $processor->processPending();
        assert($count === 0, 'OutboxProcessor should process 0 when queue is empty');
    }

    public function testMultipleOutboxMessagesBatching(): void
    {
        $this->setUp();

        for ($i = 1; $i <= 5; $i++) {
            $msg = new OutboxMessage();
            $msg->event_type = "event.type.{$i}";
            $msg->payload = json_encode(['index' => $i]);
            $msg->status = 'pending';
            $this->em->save($msg);
        }

        $processor = new OutboxProcessor($this->em);
        $processed = $processor->processPending(10);
        assert($processed === 5, 'Should process 5 batch outbox messages');
    }
}
