<?php

declare(strict_types=1);

namespace Tests\Integration\Outbox;

use App\Application\Contracts\EntityStoreInterface;
use App\Cqrs\Outbox\OutboxProcessor;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\OutboxMessage;
use App\Domain\Enums\OutboxStatus;
use App\Events\EventDispatcher;
use App\Events\EventRegistry;
use App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository;
use PHPUnit\Framework\TestCase;

class OutboxLeaseAndRetryIntegrationTest extends TestCase
{
    private Connection $connection;
    private DatabaseOutboxRepository $repository;
    private EntityManager $em;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->em = new EntityManager($this->connection);
        $this->repository = new DatabaseOutboxRepository($this->connection);
    }

    public function testClaimNextLeaseAndOwnershipToken(): void
    {
        $msg1 = $this->repository->append('test.event.one', ['data' => 1], 'tenant_1');
        $msg2 = $this->repository->append('test.event.two', ['data' => 2], 'tenant_1');

        $token1 = 'worker_token_abc';
        $claimed = $this->repository->claimNext(10, 60, $token1, 'tenant_1');

        $this->assertCount(2, $claimed);
        $this->assertSame($token1, $claimed[0]->claim_token);
        $this->assertSame($token1, $claimed[1]->claim_token);
        $this->assertSame(OutboxStatus::PROCESSING, $claimed[0]->getStatus());
        $this->assertSame(OutboxStatus::PROCESSING, $claimed[1]->getStatus());

        $token2 = 'worker_token_xyz';
        $secondClaim = $this->repository->claimNext(10, 60, $token2, 'tenant_1');
        $this->assertEmpty($secondClaim);

        $renewed = $this->repository->renewLease((int)$claimed[0]->id, $token1, 120);
        $this->assertTrue($renewed);

        $renewWrongToken = $this->repository->renewLease((int)$claimed[0]->id, 'wrong_token', 120);
        $this->assertFalse($renewWrongToken);

        $completeWrongToken = $this->repository->complete((int)$claimed[0]->id, 'wrong_token');
        $this->assertFalse($completeWrongToken);

        $completed = $this->repository->complete((int)$claimed[0]->id, $token1);
        $this->assertTrue($completed);

        $reloaded = $this->repository->find((int)$claimed[0]->id);
        $this->assertInstanceOf(OutboxMessage::class, $reloaded);
        $this->assertSame(OutboxStatus::PROCESSED, $reloaded->getStatus());
        $this->assertNull($reloaded->claim_token);
    }

    public function testFailWithExponentialBackoffAndDeadLetter(): void
    {
        $msg = $this->repository->append('test.failing.event', ['data' => 'fail'], 'tenant_1');
        $token = 'worker_fail_token';

        $claimed = $this->repository->claimNext(1, 60, $token, 'tenant_1');
        $this->assertCount(1, $claimed);

        $failWrongToken = $this->repository->fail((int)$msg->id, 'wrong_token', new \RuntimeException('Temporary DB outage'), false, 10);
        $this->assertFalse($failWrongToken);

        $this->repository->fail((int)$msg->id, $token, new \RuntimeException('Temporary DB outage'), false, 10);

        $reloaded = $this->repository->find((int)$msg->id);
        $this->assertInstanceOf(OutboxMessage::class, $reloaded);
        $this->assertSame(OutboxStatus::PENDING, $reloaded->getStatus());
        $this->assertSame('Temporary DB outage', $reloaded->error);
        $this->assertNotNull($reloaded->available_at);

        $claimedAgain = $this->repository->claimNext(1, 60, 'another_token', 'tenant_1');
        $this->assertEmpty($claimedAgain);

        $deadMsgOrigin = $this->repository->append('test.dead.event', ['data' => 'fatal'], 'tenant_1');
        $deadToken = 'worker_dead_token';
        $claimedDead = $this->repository->claimNext(1, 60, $deadToken, 'tenant_1');
        $this->assertCount(1, $claimedDead);

        $this->repository->fail((int)$deadMsgOrigin->id, $deadToken, new \InvalidArgumentException('Fatal schema error'), true);
        $deadMsg = $this->repository->find((int)$deadMsgOrigin->id);
        $this->assertInstanceOf(OutboxMessage::class, $deadMsg);
        $this->assertSame(OutboxStatus::DEAD_LETTER, $deadMsg->getStatus());
    }
}
