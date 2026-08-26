<?php

declare(strict_types=1);

namespace Tests\Integration;


use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\User;

class DatabaseCrudIntegrationTest extends TestCase
{
    public function testDatabaseCrudAndEntityManagerWithSQLiteMemory(): void
    {
        $dbPath = __DIR__ . '/../../storage/test_integration.sqlite';
        if (file_exists($dbPath)) {
            @unlink($dbPath);
        }

        $connection = new Connection([
            'driver' => 'sqlite',
            'database' => $dbPath,
        ]);
        $runner = new MigrationRunner($connection);
        $runner->runUp();

        $em = new EntityManager($connection);

        $user = new User();
        $user->username = 'integration_user';
        $user->email = 'integration@forum.local';
        $user->password_hash = 'hash123';
        $user->role_id = 1;

        $em->persist($user);
        $em->flush();

        assert($user->id !== null && $user->id > 0, 'Persisted user should have ID');

        /** @var User $found */
        $found = $em->find(User::class, $user->id);
        assert($found !== null, 'Saved user should be queryable via EntityManager::find');
        assert($found->username === 'integration_user', 'Found user username should match');

        $found->username = 'updated_user';
        $em->persist($found);
        $em->flush();

        /** @var User $updated */
        $updated = $em->find(User::class, $user->id);
        assert($updated->username === 'updated_user', 'Updated username should persist');
    }
}
