<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Auth\Gate;
use App\Auth\PersonalAccessToken;
use App\Auth\RbacEngine;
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
        $rbac = new RbacEngine($this->em);
        /** @var \App\Domain\Entities\Role $adminRole */
        $adminRole = $this->em->findOneBy(\App\Domain\Entities\Role::class, ['slug' => 'admin']);
        /** @var \App\Domain\Entities\Role $memberRole */
        $memberRole = $this->em->findOneBy(\App\Domain\Entities\Role::class, ['slug' => 'member']);

        // Admin has thread.create
        if (!$rbac->userHasPermission($adminRole->id, 'thread.create')) {
            throw new \Exception('RbacEngine failed to grant thread.create to admin');
        }

        // Member has thread.create
        if (!$rbac->userHasPermission($memberRole->id, 'thread.create')) {
            throw new \Exception('RbacEngine failed to grant thread.create to member');
        }

        // Member does NOT have admin.access
        if ($rbac->userHasPermission($memberRole->id, 'admin.access')) {
            throw new \Exception('RbacEngine incorrectly granted admin.access to member');
        }
    }

    public function testGatePolicyAuthorization(): void
    {
        $admin = new User();
        $admin->id = 1;
        $admin->role_id = 1;

        $owner = new User();
        $owner->id = 2;
        $owner->role_id = \App\Domain\Entities\Role::ROLE_MEMBER;

        $stranger = new User();
        $stranger->id = 3;
        $stranger->role_id = \App\Domain\Entities\Role::ROLE_MEMBER;

        $thread = new Thread();
        $thread->id = 10;
        $thread->user_id = 2;

        // Owner can update
        if (!Gate::allows($owner, 'update', $thread)) {
            throw new \Exception('Gate failed to allow thread owner to update');
        }

        // Admin can update
        if (!Gate::allows($admin, 'update', $thread)) {
            throw new \Exception('Gate failed to allow admin to update thread');
        }

        // Stranger cannot update
        if (Gate::allows($stranger, 'update', $thread)) {
            throw new \Exception('Gate allowed non-owner stranger to update thread');
        }
    }

    public function testTwoFactorTotpVerification(): void
    {
        $twoFactor = new TwoFactorManager();
        $secret = $twoFactor->generateSecret();

        if (strlen($secret) !== 16) {
            throw new \Exception('TwoFactorManager secret length mismatch');
        }

        $codes = $twoFactor->generateRecoveryCodes(4);
        if (count($codes) !== 4) {
            throw new \Exception('TwoFactorManager failed to generate recovery codes');
        }
    }

    public function testPersonalAccessToken(): void
    {
        $tokenData = PersonalAccessToken::createToken(1, 'mobile_app');
        $plain = $tokenData['plain_text_token'];
        $hash = $tokenData['token_hash'];

        if (!PersonalAccessToken::verify($plain, $hash)) {
            throw new \Exception('PersonalAccessToken verification failed');
        }
    }
}
