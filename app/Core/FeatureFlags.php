<?php

declare(strict_types=1);

namespace App\Core;

class FeatureFlags
{
    public static function isEnabled(string $flagName, ?int $userId = null, string|int|null $tenantId = null, array $context = []): bool
    {
        return FeatureFlagManager::getInstance()->isEnabled($flagName, $userId, $tenantId, $context);
    }

    public static function setFlag(string $flagName, bool|callable|FeatureFlagDefinition $value): void
    {
        FeatureFlagManager::getInstance()->setFlag($flagName, $value);
    }

    public static function register(FeatureFlagDefinition $definition): void
    {
        FeatureFlagManager::getInstance()->register($definition);
    }

    public static function all(?int $userId = null, string|int|null $tenantId = null, array $context = []): array
    {
        return FeatureFlagManager::getInstance()->all($userId, $tenantId, $context);
    }

    public static function reset(): void
    {
        FeatureFlagManager::getInstance()->reset();
    }
}
