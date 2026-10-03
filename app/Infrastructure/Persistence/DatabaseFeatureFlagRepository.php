<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Core\FeatureFlagDefinition;
use App\Core\FeatureFlagRepositoryInterface;
use App\Database\Connection;
use App\Database\Query\QueryBuilder;

final class DatabaseFeatureFlagRepository implements FeatureFlagRepositoryInterface
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? (function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : new Connection());
    }

    public function find(string $flagName, string $tenantId): ?FeatureFlagDefinition
    {
        $row = (new QueryBuilder($this->connection))
            ->table('feature_flags')
            ->where('tenant_id', '=', $tenantId)
            ->where('flag_name', '=', $flagName)
            ->first();

        if (!is_array($row)) {
            return null;
        }

        return $this->hydrate($row);
    }

    public function all(string $tenantId): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('feature_flags')
            ->where('tenant_id', '=', $tenantId)
            ->orderBy('flag_name', 'asc')
            ->get();

        $flags = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                $definition = $this->hydrate($row);
                $flags[$definition->getName()] = $definition;
            }
        }

        return $flags;
    }

    public function save(string $tenantId, FeatureFlagDefinition $definition): void
    {
        $now = date('Y-m-d H:i:s');
        $allowedUsers = json_encode($definition->getAllowedUserIds(), JSON_THROW_ON_ERROR);
        $allowedTenants = json_encode($definition->getAllowedTenantIds(), JSON_THROW_ON_ERROR);

        $existing = (new QueryBuilder($this->connection))
            ->table('feature_flags')
            ->select('id')
            ->where('tenant_id', '=', $tenantId)
            ->where('flag_name', '=', $definition->getName())
            ->first();

        if (is_array($existing) && isset($existing['id'])) {
            (new QueryBuilder($this->connection))
                ->table('feature_flags')
                ->where('id', '=', (int)$existing['id'])
                ->update([
                    'is_enabled' => $definition->isEnabled() ? 1 : 0,
                    'rollout_percentage' => $definition->getRolloutPercentage(),
                    'description_key' => $definition->getDescriptionKey(),
                    'allowed_users' => $allowedUsers,
                    'allowed_tenants' => $allowedTenants,
                    'updated_at' => $now,
                ]);
            return;
        }

        (new QueryBuilder($this->connection))
            ->table('feature_flags')
            ->insert([
                'tenant_id' => $tenantId,
                'flag_name' => $definition->getName(),
                'is_enabled' => $definition->isEnabled() ? 1 : 0,
                'rollout_percentage' => $definition->getRolloutPercentage(),
                'description_key' => $definition->getDescriptionKey(),
                'allowed_users' => $allowedUsers,
                'allowed_tenants' => $allowedTenants,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
    }

    public function delete(string $tenantId, string $flagName): void
    {
        (new QueryBuilder($this->connection))
            ->table('feature_flags')
            ->where('tenant_id', '=', $tenantId)
            ->where('flag_name', '=', $flagName)
            ->delete();
    }

    private function hydrate(array $row): FeatureFlagDefinition
    {
        $allowedUsers = !empty($row['allowed_users']) ? json_decode((string)$row['allowed_users'], true) : [];
        $allowedTenants = !empty($row['allowed_tenants']) ? json_decode((string)$row['allowed_tenants'], true) : [];

        return new FeatureFlagDefinition(
            (string)$row['flag_name'],
            (int)$row['is_enabled'] === 1,
            (string)($row['description_key'] ?? ''),
            (int)($row['rollout_percentage'] ?? 100),
            is_array($allowedUsers) ? $allowedUsers : [],
            is_array($allowedTenants) ? $allowedTenants : []
        );
    }
}
