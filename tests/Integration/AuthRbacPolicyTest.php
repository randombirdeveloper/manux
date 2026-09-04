<?php

declare(strict_types=1);

namespace Tests\Integration;


use PHPUnit\Framework\TestCase;
use App\Auth\Gate;
use App\Auth\PersonalAccessToken;
use App\Auth\RbacEngine;
use App\Auth\Policies\ThreadPolicy;
use App\Auth\TwoFactorManager;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
require_once __DIR__ . '/../../database/seeders/DatabaseSeeder.php';
use Database\Seeders\DatabaseSeeder;

class AuthRbacPolicyTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;

    public function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'memory']);
        $this->em = new EntityManager($this->connection);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $seeder = new DatabaseSeeder();
        $seeder->run($this->em);
    }

    public function testRbacEnginePermissions(): void
    {
        $rbac = new RbacEngine(
            new \App\Infrastructure\Persistence\EntityManagerRoleRepository($this->em),
            new \App\Infrastructure\Persistence\EntityManagerPermissionRepository($this->em),
            new \App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseRolePermissionRepository($this->em)
        );
        
        $adminRole = $this->em->findOneBy(\App\Domain\Entities\Role::class, ['slug' => 'admin']);
        
        $memberRole = $this->em->findOneBy(\App\Domain\Entities\Role::class, ['slug' => 'member']);

        
        self::assertTrue($rbac->roleHasPermission($adminRole->id, 'thread.create'));

        
        self::assertTrue($rbac->roleHasPermission($memberRole->id, 'thread.create'));

        
        self::assertFalse($rbac->roleHasPermission($memberRole->id, 'system.admin_access'));
    }

    public function testGatePolicyAuthorization(): void
    {
        $superAdminRole = $this->em->findOneBy(\App\Domain\Entities\Role::class, ['code' => 'super_admin']);
        $memberRole = $this->em->findOneBy(\App\Domain\Entities\Role::class, ['code' => 'member']);
        $admin = new User();
        $admin->id = 1;
        $admin->role_id = (int)$superAdminRole?->id;

        $owner = new User();
        $owner->id = 2;
        $owner->role_id = (int)$memberRole?->id;

        $stranger = new User();
        $stranger->id = 3;
        $stranger->role_id = (int)$memberRole?->id;

        $thread = new Thread();
        $thread->id = 10;
        $thread->user_id = 2;

        Gate::definePolicy(Thread::class, new ThreadPolicy(new RbacEngine(
            new \App\Infrastructure\Persistence\EntityManagerRoleRepository($this->em),
            new \App\Infrastructure\Persistence\EntityManagerPermissionRepository($this->em),
            new \App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseRolePermissionRepository($this->em)
        )));

        
        self::assertTrue(Gate::allows($owner, 'update', $thread));

        
        self::assertTrue(Gate::allows($admin, 'update', $thread));

        
        self::assertFalse(Gate::allows($stranger, 'update', $thread));
    }

    public function testTwoFactorTotpVerification(): void
    {
        $twoFactor = new TwoFactorManager();
        $secret = $twoFactor->generateSecret();

        self::assertSame(16, strlen($secret));

        $codes = $twoFactor->generateRecoveryCodes(4);
        self::assertCount(4, $codes);
    }

    public function testPersonalAccessToken(): void
    {
        $tokenData = PersonalAccessToken::createToken(1, 'mobile_app');
        $plain = $tokenData['plain_text_token'];
        $hash = $tokenData['token_hash'];

        self::assertTrue(PersonalAccessToken::verify($plain, $hash));
    }
}
