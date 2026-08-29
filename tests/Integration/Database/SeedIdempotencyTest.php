<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use Database\Seeders\DatabaseSeeder;
use App\Domain\Entities\Role;
use App\Domain\Entities\User;
use App\Infrastructure\Persistence\EntityManagerRoleRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use PHPUnit\Framework\TestCase;

final class SeedIdempotencyTest extends TestCase
{
    public function testSeedIsIdempotentOnCleanDatabase(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $migrationRunner = new MigrationRunner($connection);
        $migrationRunner->runUp();

        $em = new EntityManager($connection);
        $seeder = new DatabaseSeeder();

        $seeder->run($em);

        $roleRepo = new EntityManagerRoleRepository($em);
        $userRepo = new EntityManagerUserRepository($em);

        $initialRoles = $roleRepo->findAll();
        $initialUsers = $userRepo->findAll();
        $this->assertNotEmpty($initialRoles);
        $this->assertNotEmpty($initialUsers);

        $adminBefore = $userRepo->findByUsername('admin');
        $this->assertNotNull($adminBefore);
        $passwordHashBefore = $adminBefore->password_hash;

        $seeder->run($em);

        $rolesAfter = $roleRepo->findAll();
        $usersAfter = $userRepo->findAll();

        $this->assertCount(count($initialRoles), $rolesAfter);
        $this->assertCount(count($initialUsers), $usersAfter);

        $adminAfter = $userRepo->findByUsername('admin');
        $this->assertNotNull($adminAfter);
        $this->assertSame($passwordHashBefore, $adminAfter->password_hash);
    }
}
