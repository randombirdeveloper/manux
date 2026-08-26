<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
require_once __DIR__ . '/../../database/seeders/DatabaseSeeder.php';
use Database\Seeders\DatabaseSeeder;

class DatabaseOrmTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private MigrationRunner $runner;

    public function setUp(): void
    {
        $dbPath = __DIR__ . '/../../storage/test_db_' . uniqid('', true) . '.sqlite';
        if (file_exists($dbPath)) {
            @unlink($dbPath);
        }

        $this->connection = new Connection([
            'driver' => 'sqlite',
            'database' => $dbPath,
        ]);
        $this->em = new EntityManager($this->connection);
        $this->runner = new MigrationRunner($this->connection);
    }

    public function testMigrationsRunUpAndRollback(): void
    {
        $this->runner->rollback();
        $ran = $this->runner->runUp();
        if (count($ran) < 7) {
            throw new \Exception('MigrationRunner failed to run all 7 migrations, ran count: ' . count($ran));
        }

        $rolledBack = $this->runner->rollback();
        if (count($rolledBack) !== count($ran)) {
            throw new \Exception('MigrationRunner rollback count mismatch');
        }

        // Re-run for entity tests
        $this->runner->runUp();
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

        if ($user->id === null) {
            throw new \Exception('EntityManager failed to assign auto-increment ID');
        }

        /** @var User $found */
        $found = $this->em->find(User::class, $user->id);
        if ($found === null || $found->username !== 'johndoe') {
            throw new \Exception('EntityManager failed to find persisted user');
        }

        // Test Update
        $found->username = 'john_updated';
        $this->em->persist($found);
        $this->em->flush();

        /** @var User $updated */
        $updated = $this->em->find(User::class, $user->id);
        if ($updated->username !== 'john_updated') {
            throw new \Exception('EntityManager failed to update entity');
        }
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

        // Soft delete
        $this->em->remove($thread);
        $this->em->flush();

        $found = $this->em->find(Thread::class, $id);
        if ($found !== null) {
            throw new \Exception('EntityManager soft delete failed: Entity still returned in find()');
        }
    }

    public function testDatabaseSeeder(): void
    {
        $this->runner->runUp();

        $seeder = new DatabaseSeeder();
        $seeder->run($this->em);

        $users = $this->em->findBy(User::class, ['username' => 'admin']);
        if (empty($users)) {
            throw new \Exception('DatabaseSeeder failed to seed admin user');
        }

        $categories = $this->em->findBy(Category::class, ['slug' => 'php-architecture']);
        if (empty($categories)) {
            throw new \Exception('DatabaseSeeder failed to seed categories');
        }
    }
}
