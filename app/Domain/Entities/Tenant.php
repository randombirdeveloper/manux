<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\Enums\TenantStatus;

class Tenant
{
    public ?int $id = null;
    public string $slug = '';
    public string $name = '';
    public int $status = 1;
    public ?string $created_at = null;
    public ?string $updated_at = null;

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
        $this->updated_at = date('Y-m-d H:i:s');
        $this->status = TenantStatus::ACTIVE->value;
    }

    public function getStatus(): TenantStatus
    {
        return TenantStatus::fromValue($this->status);
    }

    public function setStatus(int|string|TenantStatus $status): void
    {
        $this->status = TenantStatus::fromValue($status)->value;
    }

    public function isActive(): bool
    {
        return $this->getStatus() === TenantStatus::ACTIVE;
    }
}
