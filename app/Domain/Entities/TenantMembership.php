<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class TenantMembership
{
    public ?int $id = null;
    public int $tenant_id = 1;
    public int $user_id = 0;
    public int $role_id = 1;
    public string $status = 'active';
    public ?string $created_at = null;

    public function __construct()
    {
        $this->created_at = date('Y-m-d H:i:s');
    }
}
