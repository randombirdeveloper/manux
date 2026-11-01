<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Cqrs\CommandBus;
use App\Cqrs\CommandHandlerInterface;
use App\Cqrs\Commands\BanUserCommand;
use App\Cqrs\Commands\BanUserHandler;
use App\Cqrs\Commands\CreatePostCommand;
use App\Cqrs\Commands\CreatePostHandler;
use App\Cqrs\Commands\CreateThreadCommand;
use App\Cqrs\Commands\CreateThreadHandler;
use App\Cqrs\Commands\LockThreadCommand;
use App\Cqrs\Commands\LockThreadHandler;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Cqrs\Outbox\OutboxProcessor;
use App\Cqrs\Queries\GetThreadDetailHandler;
use App\Cqrs\Queries\GetThreadDetailQuery;
use App\Cqrs\Queries\GetThreadListHandler;
use App\Cqrs\Queries\GetThreadListQuery;
use App\Cqrs\QueryBus;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\OutboxMessage;
use App\Domain\Entities\User;
use App\Domain\Enums\OutboxStatus;
use App\Domain\Events\ThreadLockedEvent;
use App\Domain\Specifications\AbstractSpecification;
use App\Events\EventDispatcher;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\Modules\Operations\Infrastructure\Persistence\DatabaseOutboxRepository;
use App\Shared\Application\Bus\CommandInterface;
use App\Shared\Application\Bus\QueryInterface;
use PHPUnit\Framework\TestCase;

final class CqrsAndOutboxDeepPipelineTest extends TestCase
{
    private EntityManager $em;

    protected function setUp(): void
    {
        $conn = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $this->em = new EntityManager($conn);
        (new MigrationRunner($conn))->runUp();
    }

    public function testCommandBusCallableAndInterfaceHandlerDispatch(): void
    {
        $bus = new CommandBus();
        $called = false;

        $command = new class () implements CommandInterface {
            public string $title = 'Test Command';
        };

        $bus->register($command::class, function (object $cmd) use (&$called): string {
            $called = true;
            return $cmd->title;
        });

        $result = $bus->dispatch($command);
        $this->assertTrue($called);
        $this->assertSame('Test Command', $result);

        $handler = new class () implements CommandHandlerInterface {
            public bool $handled = false;

            public function handle(object $command): string
            {
                $this->handled = true;
                return 'success_result';
            }
        };

        $bus2 = new CommandBus();
        $bus2->register($command::class, $handler);
        $this->assertSame('success_result', $bus2->dispatch($command));
        $this->assertTrue($handler->handled);
    }

    public function testCommandBusAndQueryBusUnregisteredHandlersThrowException(): void
    {
        $bus = new CommandBus();
        $command = new class () implements CommandInterface {};

        $caughtCmd = false;
        try {
            $bus->dispatch($command);
        } catch (\InvalidArgumentException $e) {
            $caughtCmd = str_contains($e->getMessage(), 'No CommandHandler registered');
        }
        $this->assertTrue($caughtCmd);

        $queryBus = new QueryBus();
        $queryObj = new class () implements QueryInterface {
            public int $id = 10;
        };

        $caughtQuery = false;
        try {
            $queryBus->ask($queryObj);
        } catch (\InvalidArgumentException $e) {
            $caughtQuery = str_contains($e->getMessage(), 'No QueryHandler registered');
        }
        $this->assertTrue($caughtQuery);

        $queryBus->register($queryObj::class, fn (object $q): string => "data_for_id_{$q->id}");
        $this->assertSame('data_for_id_10', $queryBus->ask($queryObj));
    }

    public function testOutboxDispatcherAndProcessorPipeline(): void
    {
        $outboxRepo = new DatabaseOutboxRepository($this->em);
        $dispatcher = new OutboxDispatcher($outboxRepo);
        $event = new ThreadLockedEvent(10, 1, 'Moderation lock');

        $message = $dispatcher->dispatch($event);
        $this->assertInstanceOf(OutboxMessage::class, $message);
        $this->assertSame(OutboxStatus::PENDING, $message->getStatus());
        $this->assertSame(ThreadLockedEvent::class, $message->event_name);

        $processor = new OutboxProcessor($outboxRepo, new EventDispatcher());
        $count = $processor->processPending(10);
        $this->assertGreaterThanOrEqual(1, $count);
    }

    public function testFullCqrsThreadPostLockAndBanPipeline(): void
    {
        $user = new User();
        $user->username = 'cqrsuser_' . uniqid();
        $user->email = 'cqrs_' . uniqid() . '@forum.local';
        $user->password_hash = 'hash';
        $this->em->persist($user);

        $cat = new Category();
        $cat->name = 'CQRS Category';
        $cat->slug = 'cqrs-category-' . uniqid();
        $this->em->persist($cat);
        $this->em->flush();

        $threadRepo = new EntityManagerThreadRepository($this->em);
        $postRepo = new EntityManagerPostRepository($this->em);
        $userRepo = new EntityManagerUserRepository($this->em);
        $outboxRepo = new DatabaseOutboxRepository($this->em);
        $dispatcher = new OutboxDispatcher($outboxRepo);

        $commandBus = new CommandBus();
        $commandBus->register(CreateThreadCommand::class, new CreateThreadHandler($threadRepo, null, $dispatcher, $postRepo));
        $commandBus->register(CreatePostCommand::class, new CreatePostHandler($postRepo, null, $threadRepo));
        $commandBus->register(LockThreadCommand::class, new LockThreadHandler($threadRepo));
        $commandBus->register(BanUserCommand::class, new BanUserHandler($userRepo));

        $queryBus = new QueryBus();
        $queryBus->register(GetThreadListQuery::class, new GetThreadListHandler($threadRepo));
        $queryBus->register(GetThreadDetailQuery::class, new GetThreadDetailHandler($threadRepo, $postRepo));

        $thread = $commandBus->dispatch(new CreateThreadCommand($cat->id, $user->id, 'CQRS Thread Title', 'CQRS Initial Content text'));
        $this->assertNotNull($thread->id);

        $post = $commandBus->dispatch(new CreatePostCommand($thread->id, $user->id, 'CQRS Post reply content'));
        $this->assertNotNull($post->id);

        $lockedThread = $commandBus->dispatch(new LockThreadCommand($thread->id, $user->id));
        $this->assertTrue($lockedThread->is_locked);

        $bannedUser = $commandBus->dispatch(new BanUserCommand($user->id, 'Spamming'));
        $this->assertFalse($bannedUser->is_active);

        $list = $queryBus->ask(new GetThreadListQuery($cat->id, 10));
        $this->assertNotEmpty($list);

        $detail = $queryBus->ask(new GetThreadDetailQuery($thread->id));
        $this->assertArrayHasKey('thread', $detail);
        $this->assertGreaterThanOrEqual(2, count($detail['posts']));
    }

    public function testSpecificationsCombinators(): void
    {
        $makeSpec = static fn (bool $res): AbstractSpecification => new class ($res) extends AbstractSpecification {
            public function __construct(private bool $result)
            {
            }

            public function isSatisfiedBy(mixed $candidate): bool
            {
                return $this->result;
            }
        };

        $trueSpec = $makeSpec(true);
        $falseSpec = $makeSpec(false);
        $dummy = new \stdClass();

        $this->assertFalse($trueSpec->and($falseSpec)->isSatisfiedBy($dummy));
        $this->assertTrue($trueSpec->or($falseSpec)->isSatisfiedBy($dummy));
        $this->assertFalse($trueSpec->not()->isSatisfiedBy($dummy));
    }
}
