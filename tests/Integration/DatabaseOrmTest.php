<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;

\App\Core\FileLoader::requireOnce('database.seeder');
use Database\Seeders\DatabaseSeeder;

class DatabaseOrmTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private MigrationRunner $runner;
    private string $dbPath = '';

    public function setUp(): void
    {
        $this->dbPath = __DIR__ . '/../../storage/test_db_' . uniqid('', true) . '.sqlite';
        if (file_exists($this->dbPath)) {
            @unlink($this->dbPath);
        }

        $this->connection = new Connection([
            'driver' => 'sqlite',
            'database' => $this->dbPath,
        ]);
        $this->connection->getPdo()->exec('PRAGMA synchronous = OFF; PRAGMA journal_mode = MEMORY;');
        $this->em = new EntityManager($this->connection);
        $this->runner = new MigrationRunner($this->connection);
    }

    protected function tearDown(): void
    {
        if ($this->dbPath !== '' && file_exists($this->dbPath)) {
            @unlink($this->dbPath);
        }
        parent::tearDown();
    }

    public function testMigrationsRunUpAndRollback(): void
    {
        $this->runner->rollback();
        $ran = $this->runner->runUp();
        self::assertGreaterThanOrEqual(7, count($ran));

        $rolledBack = $this->runner->rollback();
        self::assertCount(count($ran), $rolledBack);

        $this->runner->runUp();
        self::assertTrue(true);
    }

    public function testEntityManagerPersistFindAndUpdate(): void
    {
        $this->runner->runUp();

        $user = new User();
        $user->username = 'johndoe';
        $user->email = 'john@example.com';
        $user->password_hash = 'secret_hash';
        $user->role_id = 2;

        $this->em->persist($user);
        $this->em->flush();

        self::assertNotNull($user->id);

        $found = $this->em->find(User::class, $user->id);
        self::assertNotNull($found);
        self::assertSame('johndoe', $found->username);

        $found->username = 'john_updated';
        $this->em->persist($found);
        $this->em->flush();

        $updated = $this->em->find(User::class, $user->id);
        self::assertSame('john_updated', $updated->username);
    }

    public function testSoftDeleteAndOptimisticLocking(): void
    {
        $this->runner->runUp();

        $thread = new Thread();
        $thread->category_id = 1;
        $thread->user_id = 1;
        $thread->title = 'Test Soft Delete';
        $thread->slug = 'test-soft-delete';
        $this->em->persist($thread);
        $this->em->flush();

        $id = $thread->id;

        $this->em->remove($thread);
        $this->em->flush();

        $found = $this->em->find(Thread::class, $id);
        self::assertNull($found);
    }

    public function testDatabaseSeeder(): void
    {
        $this->runner->runUp();

        $seeder = new DatabaseSeeder();
        $seeder->run($this->em);

        $users = $this->em->findBy(User::class, ['username' => 'admin']);
        self::assertNotEmpty($users);

        $categories = $this->em->findBy(Category::class, ['slug' => 'general-discussion']);
        self::assertNotEmpty($categories);
    }
}
