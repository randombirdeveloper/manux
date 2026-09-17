<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Tenant;
use App\Domain\Entities\TenantMembership;
use App\Infrastructure\Persistence\EntityManagerTenantMembershipRepository;
use App\Infrastructure\Persistence\EntityManagerTenantRepository;
use PHPUnit\Framework\TestCase;

final class TenantRepositoryIntegrationTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private EntityManagerTenantRepository $tenantRepo;
    private EntityManagerTenantMembershipRepository $membershipRepo;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($this->connection))->runUp();
        $this->em = new EntityManager($this->connection);
        $this->tenantRepo = new EntityManagerTenantRepository($this->em);
        $this->membershipRepo = new EntityManagerTenantMembershipRepository($this->em);
    }

    public function testTenantSaveAndFind(): void
    {
        $tenant = new Tenant();
        $tenant->slug = 'community-hub';
        $tenant->name = 'Community Hub';
        $tenant->setStatus(\App\Domain\Enums\TenantStatus::ACTIVE);

        $this->tenantRepo->save($tenant);
        self::assertNotNull($tenant->id);

        $foundById = $this->tenantRepo->find((int)$tenant->id);
        self::assertNotNull($foundById);
        self::assertSame('community-hub', $foundById->slug);

        $foundBySlug = $this->tenantRepo->findBySlug('community-hub');
        self::assertNotNull($foundBySlug);
        self::assertSame('Community Hub', $foundBySlug->name);
    }

    public function testTenantMembershipSaveAndFind(): void
    {
        $membership = new TenantMembership();
        $membership->tenant_id = 1;
        $membership->user_id = 42;
        $membership->role_id = 2;
        $membership->setStatus(\App\Domain\Enums\TenantMembershipStatus::ACTIVE);

        $this->membershipRepo->save($membership);
        self::assertNotNull($membership->id);

        $found = $this->membershipRepo->findByTenantAndUser(1, 42);
        self::assertNotNull($found);
        self::assertSame(2, $found->role_id);
        self::assertSame(\App\Domain\Enums\TenantMembershipStatus::ACTIVE->value, $found->status);
        self::assertSame(\App\Domain\Enums\TenantMembershipStatus::ACTIVE, $found->getStatus());

        $notFound = $this->membershipRepo->findByTenantAndUser(1, 999);
        self::assertNull($notFound);
    }
}
