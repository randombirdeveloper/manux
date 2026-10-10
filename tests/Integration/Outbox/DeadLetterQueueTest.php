<?php

declare(strict_types=1);

namespace Tests\Integration\Outbox;

use App\Application\Admin\Outbox\OutboxCommandService;
use App\Application\Admin\Outbox\OutboxQueryService;
use App\Database\Connection;
use App\Database\MigrationRunner;
use App\Domain\Entities\OutboxMessage;
use App\Domain\Enums\OutboxStatus;
use App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository;
use PHPUnit\Framework\TestCase;

class DeadLetterQueueTest extends TestCase
{
    private Connection $connection;
    private DatabaseOutboxRepository $repository;
    private OutboxQueryService $queryService;
    private OutboxCommandService $commandService;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->repository = new DatabaseOutboxRepository($this->connection);
        $this->queryService = new OutboxQueryService($this->repository);
        $this->commandService = new OutboxCommandService($this->repository);
    }

    public function testDeadLetterRetrievalAndStats(): void
    {
        $msg1 = $this->repository->append('event.alpha', ['data' => 1]);
        $msg2 = $this->repository->append('event.beta', ['data' => 2]);
        $msg3 = $this->repository->append('event.gamma', ['data' => 3]);

        $this->repository->markFailed((int)$msg1->id, 'Fatal timeout exception');
        $this->repository->markFailed((int)$msg2->id, 'Connection refused');

        $stmt = $this->connection->getPdo()->prepare("UPDATE outbox_messages SET status = ? WHERE id IN (?, ?)");
        $stmt->execute([OutboxStatus::DEAD_LETTER->value, $msg1->id, $msg2->id]);

        $dlqMessages = $this->queryService->getDeadLetterMessages(50);
        $this->assertCount(2, $dlqMessages);

        $stats = $this->queryService->getStats($this->queryService->getMessages(50));
        $this->assertSame(3, $stats['total']);
        $this->assertSame(2, $stats['dead_letter']);
        $this->assertSame(1, $stats['pending']);
    }

    public function testSingleDeadLetterRetry(): void
    {
        $msg = $this->repository->append('event.test', ['key' => 'val']);
        $stmt = $this->connection->getPdo()->prepare("UPDATE outbox_messages SET status = ?, attempts = 5, error = 'Repeated failure' WHERE id = ?");
        $stmt->execute([OutboxStatus::DEAD_LETTER->value, $msg->id]);

        $dlq = $this->queryService->getDeadLetterMessages();
        $this->assertCount(1, $dlq);

        $this->commandService->retry((int)$msg->id);

        $updated = $this->queryService->getMessage((int)$msg->id);
        $this->assertNotNull($updated);
        $this->assertSame(OutboxStatus::PENDING, $updated->getStatus());
        $this->assertSame(0, $updated->attempts);
        $this->assertNull($updated->error);

        $remainingDlq = $this->queryService->getDeadLetterMessages();
        $this->assertCount(0, $remainingDlq);
    }

    public function testRetryAllDeadLetterMessages(): void
    {
        $msg1 = $this->repository->append('event.one', []);
        $msg2 = $this->repository->append('event.two', []);
        $msg3 = $this->repository->append('event.three', []);

        $stmt = $this->connection->getPdo()->prepare("UPDATE outbox_messages SET status = ?, attempts = 3 WHERE id IN (?, ?)");
        $stmt->execute([OutboxStatus::DEAD_LETTER->value, $msg1->id, $msg2->id]);

        $retriedCount = $this->commandService->retryAllDeadLetter();
        $this->assertSame(2, $retriedCount);

        $remainingDlq = $this->queryService->getDeadLetterMessages();
        $this->assertCount(0, $remainingDlq);

        $all = $this->queryService->getMessages(10);
        foreach ($all as $m) {
            $this->assertSame(OutboxStatus::PENDING, $m->getStatus());
        }
    }

    public function testDeleteDeadLetterMessage(): void
    {
        $msg = $this->repository->append('event.to_delete', []);
        $stmt = $this->connection->getPdo()->prepare("UPDATE outbox_messages SET status = ? WHERE id = ?");
        $stmt->execute([OutboxStatus::DEAD_LETTER->value, $msg->id]);

        $this->commandService->delete((int)$msg->id);

        $deleted = $this->queryService->getMessage((int)$msg->id);
        $this->assertNull($deleted);
    }
}
