<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\Enums\TenantMembershipStatus;

class TenantMembership
{
    public ?int $id = null;
    public int $tenant_id = 1;
    public int $user_id = 0;
    public int $role_id = 1;
    public int $status = 1;
    public ?string $created_at = null;

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->status = TenantMembershipStatus::ACTIVE->value;
    }

    public function getStatus(): TenantMembershipStatus
    {
        return TenantMembershipStatus::fromValue($this->status);
    }

    public function setStatus(int|string|TenantMembershipStatus $status): void
    {
        $this->status = TenantMembershipStatus::fromValue($status)->value;
    }

    public function isActive(): bool
    {
        return $this->getStatus() === TenantMembershipStatus::ACTIVE;
    }
}
