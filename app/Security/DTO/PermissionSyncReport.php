<?php

declare(strict_types=1);

namespace App\Security\DTO;

final class PermissionSyncReport
{
    public function __construct(
        public readonly array $createdPermissions = [],
        public readonly array $updatedPermissions = [],
        public readonly int $assignedRolePermissions = 0,
        public readonly array $unknownPermissions = [],
        public readonly array $syncedAliases = []
    ) {
    }

    public function toArray(): array
    {
        return [
            'created' => $this->createdPermissions,
            'updated' => $this->updatedPermissions,
            'assigned_role_permissions' => $this->assignedRolePermissions,
            'unknown' => $this->unknownPermissions,
            'synced_aliases' => $this->syncedAliases,
        ];
    }
}
