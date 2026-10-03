<?php

declare(strict_types=1);

namespace App\Core;

final class FeatureFlagDefinition
{
    private string $name;
    private string $descriptionKey;
    private bool $enabled;
    private int $rolloutPercentage;
    private array $allowedUserIds;
    private array $allowedTenantIds;
    private mixed $customRule;

    public function __construct(
        string $name,
        bool $enabled = true,
        string $descriptionKey = '',
        int $rolloutPercentage = 100,
        array $allowedUserIds = [],
        array $allowedTenantIds = [],
        ?callable $customRule = null
    ) {
        $this->name = $name;
        $this->enabled = $enabled;
        $this->descriptionKey = $descriptionKey !== '' ? $descriptionKey : 'feature_flags.' . $name;
        $this->rolloutPercentage = max(0, min(100, $rolloutPercentage));
        $this->allowedUserIds = $allowedUserIds;
        $this->allowedTenantIds = $allowedTenantIds;
        $this->customRule = $customRule;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDescriptionKey(): string
    {
        return $this->descriptionKey;
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    public function getRolloutPercentage(): int
    {
        return $this->rolloutPercentage;
    }

    public function getAllowedUserIds(): array
    {
        return $this->allowedUserIds;
    }

    public function getAllowedTenantIds(): array
    {
        return $this->allowedTenantIds;
    }

    public function getCustomRule(): ?callable
    {
        return $this->customRule;
    }

    public function withEnabled(bool $enabled): self
    {
        $clone = clone $this;
        $clone->enabled = $enabled;
        return $clone;
    }

    public function withRolloutPercentage(int $percentage): self
    {
        $clone = clone $this;
        $clone->rolloutPercentage = max(0, min(100, $percentage));
        return $clone;
    }

    public function withAllowedUserIds(array $userIds): self
    {
        $clone = clone $this;
        $clone->allowedUserIds = $userIds;
        return $clone;
    }

    public function withAllowedTenantIds(array $tenantIds): self
    {
        $clone = clone $this;
        $clone->allowedTenantIds = $tenantIds;
        return $clone;
    }

    public function withCustomRule(?callable $rule): self
    {
        $clone = clone $this;
        $clone->customRule = $rule;
        return $clone;
    }

    public function evaluate(?int $userId = null, string|int|null $tenantId = null, array $context = []): bool
    {
        if (!$this->enabled) {
            return false;
        }

        if ($tenantId !== null && !empty($this->allowedTenantIds) && !in_array($tenantId, $this->allowedTenantIds, true) && !in_array((string)$tenantId, array_map('strval', $this->allowedTenantIds), true)) {
            return false;
        }

        if ($this->customRule !== null) {
            $customTenant = is_int($tenantId) ? $tenantId : (is_numeric($tenantId) ? (int)$tenantId : ($tenantId === 'default' ? null : $tenantId));
            $ruleResult = (bool)($this->customRule)($userId, $customTenant, $context);
            if (!$ruleResult) {
                return false;
            }
        }

        if ($userId !== null) {
            if (!empty($this->allowedUserIds)) {
                return in_array($userId, $this->allowedUserIds, true);
            }

            if ($this->rolloutPercentage < 100) {
                $hash = (int)(sprintf('%u', crc32($this->name . ':' . (string)$userId)) % 100);
                return $hash < $this->rolloutPercentage;
            }
        }

        if ($userId === null && $this->rolloutPercentage < 100) {
            return false;
        }

        return true;
    }
}
