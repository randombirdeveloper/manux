<?php

declare(strict_types=1);

namespace Tests\Unit;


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

        $this->commandBus = new CommandBus(null, $this->em);
        $this->commandBus->register(CreateThreadCommand::class, new CreateThreadHandler($this->em));
    }

    public function testCreateThreadCommandViaCommandBusAndOutbox(): void
    {
        $cmd = new CreateThreadCommand(1, 1, 'Architecture with CQRS & Outbox', 'This is the post content for testing CQRS outbox pipeline.');
        $thread = $this->commandBus->dispatch($cmd);

        if ($thread->id === null || $thread->title !== 'Architecture with CQRS & Outbox') {
            throw new \Exception('CommandBus failed to dispatch CreateThreadCommand');
        }

        // Test OutboxProcessor processing outbox messages
        $processor = new OutboxProcessor($this->em);
        $processed = $processor->processPending();

        if ($processed < 1) {
            throw new \Exception('OutboxProcessor failed to process pending outbox message');
        }
    }
}
