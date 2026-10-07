<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use App\Domain\Entities\ServiceEndpointOverride;

interface EndpointOverrideRepositoryInterface
{
    public function findOverride(string $serviceKey, string $endpointKey, ?int $tenantId = null): ?ServiceEndpointOverride;

    public function findByService(string $serviceKey, ?int $tenantId = null): array;

    public function save(ServiceEndpointOverride $override): void;

    public function delete(int $id): bool;

    public function getRevision(?int $tenantId = null): int;
}
