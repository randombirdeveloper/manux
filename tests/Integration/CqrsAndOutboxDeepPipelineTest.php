<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Cqrs\CommandBus;
use App\Cqrs\CommandHandlerInterface;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Cqrs\Outbox\OutboxProcessor;
use App\Cqrs\QueryBus;
use App\Database\EntityManager;
use App\Domain\Entities\OutboxMessage;
use App\Events\EventDispatcher;
use PHPUnit\Framework\TestCase;

class DummyCqrsCommand
{
    public function __construct(
        public int $user_id = 1,
        public string $title = 'Test Command',
        public string $ip_address = '192.168.1.100'
    ) {}
}

class DummyCqrsCommandHandler implements CommandHandlerInterface
{
    public bool $handled = false;

    public function handle(object $command): string
    {
        $this->handled = true;
        return 'success_result';
    }
}

class DummyCqrsEvent
{
    public string $name = 'Initial';
}

class CustomUnregisteredQuery
{
    public int $id = 10;
}

class CqrsAndOutboxDeepPipelineTest extends TestCase
{
    private EntityManager $em;

    protected function setUp(): void
    {
        $this->em = new EntityManager();
    }

    public function testCommandBusCallableHandlerDispatch(): void
    {
        $bus = new CommandBus(em: $this->em);
        $called = false;

        $bus->register(DummyCqrsCommand::class, function (DummyCqrsCommand $cmd) use (&$called) {
            $called = true;
            return $cmd->title;
        });

        $command = new DummyCqrsCommand();
        $result = $bus->dispatch($command);

        $this->assertTrue($called);
        $this->assertEquals('Test Command', $result);
    }

    public function testCommandBusInterfaceHandlerDispatch(): void
    {
        $bus = new CommandBus(em: $this->em);
        $handler = new DummyCqrsCommandHandler();

        $bus->register(DummyCqrsCommand::class, $handler);

        $command = new DummyCqrsCommand();
        $result = $bus->dispatch($command);

        $this->assertTrue($handler->handled);
        $this->assertEquals('success_result', $result);
    }

    public function testCommandBusUnregisteredHandlerThrowsException(): void
    {
        $bus = new CommandBus(em: $this->em);
        $command = new DummyCqrsCommand();

        $caught = false;
        try {
            $bus->dispatch($command);
        } catch (\InvalidArgumentException $e) {
            $caught = str_contains($e->getMessage(), 'No CommandHandler registered');
        }

        $this->assertTrue($caught);
    }

    public function testQueryBusRegistrationAndDispatch(): void
    {
        $bus = new QueryBus();
        $queryObj = new CustomUnregisteredQuery();

        $bus->register(CustomUnregisteredQuery::class, function ($query) {
            return "data_for_id_{$query->id}";
        });

        $result = $bus->ask($queryObj);
        $this->assertEquals('data_for_id_10', $result);
    }

    public function testQueryBusUnregisteredQueryThrowsException(): void
    {
        $bus = new QueryBus();
        $queryObj = new CustomUnregisteredQuery();

        $caught = false;
        try {
            $bus->ask($queryObj);
        } catch (\InvalidArgumentException $e) {
            $caught = str_contains($e->getMessage(), 'No QueryHandler registered');
        }

        $this->assertTrue($caught);
    }

    public function testOutboxDispatcherPersistsMessage(): void
    {
        $dispatcher = new OutboxDispatcher($this->em);
        $event = new DummyCqrsEvent();
        $event->name = 'ThreadCreatedNotification';

        $message = $dispatcher->dispatch($event);

        $this->assertInstanceOf(OutboxMessage::class, $message);
        $this->assertEquals('pending', $message->status);
        $this->assertEquals(DummyCqrsEvent::class, $message->event_name);
        $this->assertStringContainsString('ThreadCreatedNotification', $message->payload);
    }

    public function testOutboxProcessorProcessesPendingMessages(): void
    {
        $dispatcher = new OutboxDispatcher($this->em);
        $event = new DummyCqrsEvent();
        $event->name = 'UserRegistered';
        $dispatcher->dispatch($event);

        $eventDispatcherMock = new EventDispatcher();
        $processor = new OutboxProcessor($this->em, $eventDispatcherMock);

        $count = $processor->processPending(10);
        $this->assertGreaterThanOrEqual(1, $count);
    }
}
