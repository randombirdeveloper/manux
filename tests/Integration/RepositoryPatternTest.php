<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Database\EntityManager;
use App\Database\MemoryPdo;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Infrastructure\Persistence\EntityManagerCategoryRepository;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use App\Infrastructure\Persistence\EntityManagerThreadRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;

class RepositoryPatternTest extends TestCase
{
    private EntityManager $em;

    public function setUp(): void
    {
        $connection = new \App\Database\Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $this->em = new EntityManager($connection);
        $runner = new \App\Database\MigrationRunner($connection);
        $runner->runUp();
    }

    public function testThreadRepositoryOperations(): void
    {
        $repo = new EntityManagerThreadRepository($this->em);

        $thread = new Thread();
        $thread->title = 'Repository Pattern Thread';
        $thread->slug = 'repository-pattern-thread';
        $thread->category_id = 1;
        $thread->user_id = 1;

        $repo->save($thread);

        $this->assertTrue($thread->id !== null, 'Thread ID should be set after save');

        $found = $repo->findBySlug('repository-pattern-thread');
        $this->assertTrue($found !== null, 'Should find thread by slug');
        $this->assertTrue($found->title === 'Repository Pattern Thread', 'Thread title match');

        $repo->incrementViews($thread->id);
        $updated = $repo->find($thread->id);
        $this->assertTrue($updated->views === 1, 'Thread views should be incremented');
    }

    public function testUserRepositoryOperations(): void
    {
        $repo = new EntityManagerUserRepository($this->em);

        $user = new User();
        $user->username = 'repo_user';
        $user->email = 'repo_user@example.com';
        $user->password_hash = 'hash123';

        $repo->save($user);

        $byEmail = $repo->findByEmail('repo_user@example.com');
        $this->assertTrue($byEmail !== null, 'Should find user by email');
        $this->assertTrue($byEmail->username === 'repo_user', 'Username match');

        $byName = $repo->findByUsername('repo_user');
        $this->assertTrue($byName !== null, 'Should find user by username');
    }
}
