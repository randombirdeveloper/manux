<?php

declare(strict_types=1);

namespace App\Core;

interface FeatureFlagRepositoryInterface
{
    public function find(string $flagName, string $tenantId): ?FeatureFlagDefinition;

    public function all(string $tenantId): array;

    public function save(string $tenantId, FeatureFlagDefinition $definition): void;

    public function delete(string $tenantId, string $flagName): void;
}
