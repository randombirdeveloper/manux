<?php

declare(strict_types=1);

namespace Tests\Integration;


use PHPUnit\Framework\TestCase;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\CreateThreadCommand;
use App\Cqrs\Commands\CreateThreadHandler;
use App\Cqrs\Outbox\OutboxProcessor;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;

class CqrsOutboxValidationTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private CommandBus $commandBus;

    public function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'memory']);
        $this->em = new EntityManager($this->connection);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $threadRepo = new \App\Infrastructure\Persistence\EntityManagerThreadRepository($this->em);
        $outboxRepo = new \App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository($this->em);
        $dispatcher = new \App\Cqrs\Outbox\OutboxDispatcher($outboxRepo);
        $this->commandBus = new CommandBus();
        $this->commandBus->register(CreateThreadCommand::class, new CreateThreadHandler($threadRepo, null, $dispatcher));
    }

    public function testCreateThreadCommandViaCommandBusAndOutbox(): void
    {
        $cmd = new CreateThreadCommand(1, 1, 'Architecture with CQRS & Outbox', 'This is the post content for testing CQRS outbox pipeline.');
        $thread = $this->commandBus->dispatch($cmd);

        self::assertNotNull($thread->id);
        self::assertSame('Architecture with CQRS & Outbox', $thread->title);

        $outboxRepo = new \App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository($this->em);
        $processor = new OutboxProcessor($outboxRepo);
        $processed = $processor->processPending();

        self::assertGreaterThanOrEqual(1, $processed);
    }
}
