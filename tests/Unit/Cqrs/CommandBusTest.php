<?php

declare(strict_types=1);

namespace Tests\Unit\Cqrs;

use App\Core\Container;
use App\Cqrs\CommandBus;
use App\Cqrs\CommandHandlerInterface;
use App\Domain\Entities\AuditLog;
use App\Logging\Logger;
use App\Shared\Application\Bus\CommandInterface;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Support\FakeEntityStore;

final class DummyMissingActionCommand implements CommandInterface
{
    public int $user_id = 1;
}

final class CommandBusTest extends TestCase
{
    private Container $container;
    private FakeEntityStore $store;
    private CommandBus $bus;

    protected function setUp(): void
    {
        $this->container = new Container();
        $this->store = new FakeEntityStore();
        $auditRepo = new \App\Infrastructure\Persistence\EntityManagerAuditLogRepository($this->store);
        $this->bus = new CommandBus($this->container, $auditRepo);
    }

    public function testDispatchExecutesCallableHandler(): void
    {
        $executed = false;
        $command = new class () implements CommandInterface {
            public int $user_id = 7;
            public string $ip_address = '192.168.1.5';
        };

        $this->bus->register($command::class, function ($cmd) use (&$executed): string {
            $executed = true;
            return 'callable_success';
        });

        $result = $this->bus->dispatch($command);

        self::assertTrue($executed);
        self::assertSame('callable_success', $result);

        $audits = $this->store->findAll(AuditLog::class);
        self::assertCount(1, $audits);
        self::assertSame(7, $audits[0]->user_id);
        self::assertSame('192.168.1.5', $audits[0]->ip_address);
    }

    public function testDispatchExecutesObjectHandlerInstance(): void
    {
        $command = new class () implements CommandInterface {
            public int $user_id = 12;
            public string $val = 'test';
        };

        $handler = new class () implements CommandHandlerInterface {
            public function handle(object $command): string
            {
                return 'object_handler_result';
            }
        };

        $this->bus->register($command::class, $handler);
        $result = $this->bus->dispatch($command);

        self::assertSame('object_handler_result', $result);
    }

    public function testDispatchResolvesContainerHandlerClass(): void
    {
        $command = new class () implements CommandInterface {
            public int $user_id = 15;
        };

        $handler = new class () implements CommandHandlerInterface {
            public function handle(object $command): string
            {
                return 'container_resolved';
            }
        };

        $handlerClass = $handler::class;
        $this->container->singleton($handlerClass, fn () => $handler);
        $this->bus->register($command::class, $handlerClass);

        $result = $this->bus->dispatch($command);
        self::assertSame('container_resolved', $result);
    }

    public function testHandlerExceptionRollsBackTransaction(): void
    {
        $command = new class () implements CommandInterface {
            public int $user_id = 1;
        };

        $this->bus->register($command::class, function (): never {
            throw new RuntimeException('Handler failure in transaction');
        });

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Handler failure in transaction');

        $this->bus->dispatch($command);
    }

    public function testUnregisteredCommandWithoutMatchingConventionThrowsException(): void
    {
        $command = new DummyMissingActionCommand();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('No CommandHandler registered for Tests\Unit\Cqrs\DummyMissingActionCommand');

        $this->bus->dispatch($command);
    }

    public function testAuditLogFailureDoesNotAbortMainCommand(): void
    {
        $failingStore = new class () extends FakeEntityStore {
            public function save(object $entity): void
            {
                if ($entity instanceof AuditLog) {
                    throw new RuntimeException('Audit DB failure');
                }
                parent::save($entity);
            }
        };

        $logger = new class () extends Logger {
            public bool $warningLogged = false;
            public function warning(\Stringable|string $message, array $context = []): void
            {
                $this->warningLogged = true;
            }
        };

        $failingAuditRepo = new \App\Infrastructure\Persistence\EntityManagerAuditLogRepository($failingStore);
        $bus = new CommandBus($this->container, $failingAuditRepo, $logger);

        $command = new class () implements CommandInterface {
            public int $user_id = 3;
        };

        $bus->register($command::class, fn (): string => 'command_completed_despite_audit_failure');

        $result = $bus->dispatch($command);

        self::assertSame('command_completed_despite_audit_failure', $result);
        self::assertTrue($logger->warningLogged);
    }
}
