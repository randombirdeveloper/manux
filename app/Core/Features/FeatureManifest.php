<?php

declare(strict_types=1);

namespace App\Core\Features;

final class FeatureManifest
{
    private readonly string $id;
    private readonly FeatureType $type;
    private readonly string $providerClass;
    private readonly int $priority;
    private readonly mixed $enabledPolicy;

    public function __construct(
        string $id,
        FeatureType $type,
        string $providerClass,
        int $priority = 100,
        mixed $enabledPolicy = true
    ) {
        $this->id = $id;
        $this->type = $type;
        $this->providerClass = $providerClass;
        $this->priority = $priority;
        $this->enabledPolicy = $enabledPolicy;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getType(): FeatureType
    {
        return $this->type;
    }

    public function getProviderClass(): string
    {
        return $this->providerClass;
    }

    public function getPriority(): int
    {
        return $this->priority;
    }

    public function isEnabled(): bool
    {
        if (is_callable($this->enabledPolicy)) {
            return (bool)call_user_func($this->enabledPolicy);
        }

        return (bool)$this->enabledPolicy;
    }
}
