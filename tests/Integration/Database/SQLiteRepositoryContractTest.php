<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\User;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use PHPUnit\Framework\TestCase;

final class SQLiteRepositoryContractTest extends TestCase
{
    public function testUserRepositoryPersistsAndFindsCanonicalUser(): void
    {
        $repository = new EntityManagerUserRepository(new EntityManager(new Connection()));
        $user = new User();
        $user->username = 'sqlite-contract-user';
        $user->email = 'sqlite-contract@example.test';
        $user->password_hash = password_hash('sqlite-contract-password', PASSWORD_ARGON2ID);
        $repository->save($user);

        self::assertNotNull($user->id);
        self::assertSame($user->id, $repository->findByEmail($user->email)?->id);
        self::assertSame($user->id, $repository->findByUsername($user->username)?->id);
    }
}
