<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Tenant;
use App\Modules\IdentityAccess\Domain\Repository\TenantRepositoryInterface;

final class EntityManagerTenantRepository implements TenantRepositoryInterface
{
    public function __construct(private EntityStoreInterface $store)
    {
    }

    public function find(int $id): ?Tenant
    {
        $entity = $this->store->find(Tenant::class, $id);
        return $entity instanceof Tenant ? $entity : null;
    }

    public function findBySlug(string $slug): ?Tenant
    {
        $entity = $this->store->findOneBy(Tenant::class, ['slug' => $slug]);
        return $entity instanceof Tenant ? $entity : null;
    }

    public function save(Tenant $tenant): void
    {
        $this->store->save($tenant);
        $this->store->flush();
    }
}
