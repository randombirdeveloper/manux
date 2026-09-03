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
        $dbPath = sys_get_temp_dir() . '/test_integration_' . bin2hex(random_bytes(6)) . '.sqlite';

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

        $this->assertTrue($user->id !== null && $user->id > 0, 'Persisted user should have ID');

        
        $found = $em->find(User::class, $user->id);
        $this->assertTrue($found !== null, 'Saved user should be queryable via EntityManager::find');
        $this->assertTrue($found->username === 'integration_user', 'Found user username should match');

        $found->username = 'updated_user';
        $em->persist($found);
        $em->flush();

        
        $updated = $em->find(User::class, $user->id);
        $this->assertTrue($updated->username === 'updated_user', 'Updated username should persist');

        unset($em, $connection);
        gc_collect_cycles();
        if (is_file($dbPath)) {
            @unlink($dbPath);
        }
    }
}
