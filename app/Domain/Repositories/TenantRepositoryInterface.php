<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Tenant;

interface TenantRepositoryInterface
{
    public function find(int $id): ?Tenant;

    public function findBySlug(string $slug): ?Tenant;

    public function save(Tenant $tenant): void;
}
