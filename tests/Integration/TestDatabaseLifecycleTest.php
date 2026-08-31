<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\EntityManager;
use App\Domain\Entities\User;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\TestCase;

final class TestDatabaseLifecycleTest extends TestCase
{
    public function testFirstTestCanMutateItsDatabase(): bool
    {
        $entityManager = new EntityManager();
        $admin = $entityManager->findOneBy(User::class, ['username' => 'admin']);
        self::assertNotNull($admin);
        $entityManager->delete($admin);
        self::assertNull($entityManager->findOneBy(User::class, ['username' => 'admin']));
        return true;
    }

    #[Depends('testFirstTestCanMutateItsDatabase')]
    public function testNextTestReceivesFreshSeededDatabase(bool $mutationCompleted): void
    {
        self::assertTrue($mutationCompleted);
        $admin = (new EntityManager())->findOneBy(User::class, ['username' => 'admin']);
        self::assertNotNull($admin);
    }
}
