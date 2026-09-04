<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Domain\Repository;

use App\Domain\Entities\TenantMembership;

interface TenantMembershipRepositoryInterface
{
    public function findByTenantAndUser(int $tenantId, int $userId): ?TenantMembership;

    public function save(TenantMembership $membership): void;
}
