<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\TenantMembership;
use App\Modules\IdentityAccess\Domain\Repository\TenantMembershipRepositoryInterface;

final class EntityManagerTenantMembershipRepository implements TenantMembershipRepositoryInterface
{
    public function __construct(private EntityStoreInterface $store)
    {
    }

    public function findByTenantAndUser(int $tenantId, int $userId): ?TenantMembership
    {
        $entity = $this->store->findOneBy(TenantMembership::class, [
            'tenant_id' => $tenantId,
            'user_id' => $userId,
        ]);
        return $entity instanceof TenantMembership ? $entity : null;
    }

    public function save(TenantMembership $membership): void
    {
        $this->store->save($membership);
        $this->store->flush();
    }
}
