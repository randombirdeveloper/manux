<?php

declare(strict_types=1);

namespace Tests\Unit;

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

class CqrsExpandedTest
{
    private EntityManager $em;
    private CommandBus $commandBus;
    private QueryBus $queryBus;

    public function setUp(): void
    {
        $dbPath = __DIR__ . '/../../storage/test_cqrs.sqlite';
        if (file_exists($dbPath)) {
            @unlink($dbPath);
        }

        $conn = new Connection([
            'driver' => 'sqlite',
            'database' => $dbPath,
        ]);
        $this->em = new EntityManager($conn);
        $this->commandBus = new CommandBus(null, $this->em);
        $this->queryBus = new QueryBus();

        $runner = new MigrationRunner($conn);
        $runner->runUp();

        $user = new User();
        $user->username = 'cqrsuser';
        $user->email = 'cqrs@forum.local';
        $user->password_hash = password_hash('secret', PASSWORD_ARGON2ID);
        $this->em->persist($user);
        $this->em->flush();

        $cat = new Category();
        $cat->name = 'CQRS Category';
        $cat->slug = 'cqrs-category';
        $this->em->persist($cat);
        $this->em->flush();

        // Register handlers
        $this->commandBus->register(CreateThreadCommand::class, new CreateThreadHandler($this->em));
        $this->commandBus->register(CreatePostCommand::class, new CreatePostHandler($this->em));
        $this->commandBus->register(LockThreadCommand::class, new LockThreadHandler($this->em));
        $this->commandBus->register(BanUserCommand::class, new BanUserHandler($this->em));

        $this->queryBus->register(GetThreadListQuery::class, new GetThreadListHandler($this->em));
        $this->queryBus->register(GetThreadDetailQuery::class, new GetThreadDetailHandler($this->em));
    }

    public function testCqrsCommandsAndQueries(): void
    {
        $this->setUp();

        // 1. Create Thread via CommandBus
        $thread = $this->commandBus->dispatch(new CreateThreadCommand(1, 1, 'CQRS Thread Title', 'CQRS Initial Content text'));
        if (!$thread->id) {
            throw new \RuntimeException("Thread creation failed");
        }

        // 2. Create Post via CommandBus
        $post = $this->commandBus->dispatch(new CreatePostCommand($thread->id, 1, 'CQRS Post reply content'));
        if (!$post->id) {
            throw new \RuntimeException("Post creation failed");
        }

        // 3. Lock Thread
        $lockedThread = $this->commandBus->dispatch(new LockThreadCommand($thread->id, 1));
        if (!$lockedThread->is_locked) {
            throw new \RuntimeException("Thread lock failed");
        }

        // 4. Ban User
        $bannedUser = $this->commandBus->dispatch(new BanUserCommand(1, 'Spamming'));
        if ($bannedUser->is_active !== false) {
            throw new \RuntimeException("User ban failed");
        }

        // 5. Query Thread List
        $list = $this->queryBus->ask(new GetThreadListQuery(1, 10));
        if (count($list) < 1) {
            throw new \RuntimeException("GetThreadListQuery returned empty");
        }

        // 6. Query Thread Detail
        $detail = $this->queryBus->ask(new GetThreadDetailQuery($thread->id));
        if (!isset($detail['thread']) || count($detail['posts']) < 2) {
            throw new \RuntimeException("GetThreadDetailQuery failed to return thread and posts");
        }
    }
}
