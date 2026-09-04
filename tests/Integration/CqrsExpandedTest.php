<?php

declare(strict_types=1);

namespace Tests\Integration;


use PHPUnit\Framework\TestCase;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\BanUserCommand;
use App\Cqrs\Commands\BanUserHandler;
use App\Cqrs\Commands\CreatePostCommand;
use App\Cqrs\Commands\CreatePostHandler;
use App\Cqrs\Commands\CreateThreadCommand;
use App\Cqrs\Commands\CreateThreadHandler;
use App\Cqrs\Commands\LockThreadCommand;
use App\Cqrs\Commands\LockThreadHandler;
use App\Cqrs\QueryBus;
use App\Cqrs\Queries\GetThreadDetailHandler;
use App\Cqrs\Queries\GetThreadDetailQuery;
use App\Cqrs\Queries\GetThreadListHandler;
use App\Cqrs\Queries\GetThreadListQuery;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\User;

class CqrsExpandedTest extends TestCase
{
    private EntityManager $em;
    private CommandBus $commandBus;
    private QueryBus $queryBus;

    private User $user;
    private Category $cat;
    private string $dbPath;

    private ?Connection $conn = null;

    public function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/test_cqrs_' . bin2hex(random_bytes(6)) . '.sqlite';
        $this->conn = new Connection([
            'driver' => 'sqlite',
            'database' => $this->dbPath,
        ]);
        $this->em = new EntityManager($this->conn);
        \App\Core\Container::getInstance()->instance(Connection::class, $this->conn);
        \App\Core\Container::getInstance()->instance(EntityManager::class, $this->em);
        $this->commandBus = new CommandBus(null, $this->em);
        $this->queryBus = new QueryBus();

        $runner = new MigrationRunner($this->conn);
        $runner->runUp();

        $this->user = new User();
        $this->user->username = 'cqrsuser_' . uniqid();
        $this->user->email = 'cqrs_' . uniqid() . '@forum.local';
        $this->user->password_hash = password_hash('test-secret-key-value-with-32-bytes', PASSWORD_ARGON2ID);
        $this->em->persist($this->user);
        $this->em->flush();

        $this->cat = new Category();
        $this->cat->name = 'CQRS Category ' . uniqid();
        $this->cat->slug = 'cqrs-category-' . uniqid();
        $this->em->persist($this->cat);
        $this->em->flush();

        $threadRepo = new \App\Infrastructure\Persistence\EntityManagerThreadRepository($this->em);
        $postRepo = new \App\Infrastructure\Persistence\EntityManagerPostRepository($this->em);
        $userRepo = new \App\Infrastructure\Persistence\EntityManagerUserRepository($this->em);

        $this->commandBus->register(CreateThreadCommand::class, new CreateThreadHandler($threadRepo, null, null, $postRepo));
        $this->commandBus->register(CreatePostCommand::class, new CreatePostHandler($postRepo, null, $threadRepo));
        $this->commandBus->register(LockThreadCommand::class, new LockThreadHandler($threadRepo));
        $this->commandBus->register(BanUserCommand::class, new BanUserHandler($userRepo));

        $this->queryBus->register(GetThreadListQuery::class, new GetThreadListHandler($threadRepo));
        $this->queryBus->register(GetThreadDetailQuery::class, new GetThreadDetailHandler($threadRepo, $postRepo));
    }

    protected function tearDown(): void
    {
        $this->conn = null;
        gc_collect_cycles();
        if ($this->dbPath !== null && is_file($this->dbPath)) {
            @unlink($this->dbPath);
        }
        parent::tearDown();
    }

    public function testCqrsCommandsAndQueries(): void
    {

        
        $thread = $this->commandBus->dispatch(new CreateThreadCommand($this->cat->id, $this->user->id, 'CQRS Thread Title', 'CQRS Initial Content text'));
        self::assertNotNull($thread->id);

        
        $post = $this->commandBus->dispatch(new CreatePostCommand($thread->id, $this->user->id, 'CQRS Post reply content'));
        self::assertNotNull($post->id);

        
        $lockedThread = $this->commandBus->dispatch(new LockThreadCommand($thread->id, $this->user->id));
        self::assertTrue($lockedThread->is_locked);

        
        $bannedUser = $this->commandBus->dispatch(new BanUserCommand($this->user->id, 'Spamming'));
        self::assertFalse($bannedUser->is_active);

        
        $list = $this->queryBus->ask(new GetThreadListQuery($this->cat->id, 10));
        self::assertNotEmpty($list);

        
        $detail = $this->queryBus->ask(new GetThreadDetailQuery($thread->id));
        self::assertArrayHasKey('thread', $detail);
        self::assertGreaterThanOrEqual(2, count($detail['posts']));
    }
}
