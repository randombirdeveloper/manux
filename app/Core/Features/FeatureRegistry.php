<?php

declare(strict_types=1);

namespace App\Core\Features;

use App\Core\Container;
use InvalidArgumentException;

final class FeatureRegistry
{
    private static ?self $defaultInstance = null;

    private array $manifests = [];

    private array $providers = [];

    public static function getDefaultInstance(): self
    {
        if (self::$defaultInstance === null) {
            self::$defaultInstance = new self();
        }

        return self::$defaultInstance;
    }

    public static function setDefaultInstance(?self $instance): void
    {
        self::$defaultInstance = $instance;
    }

    public function registerManifest(FeatureManifest $manifest): void
    {
        $id = $manifest->getId();
        if (isset($this->manifests[$id])) {
            throw new InvalidArgumentException("Feature manifest with ID '{$id}' is already registered.");
        }

        $this->manifests[$id] = $manifest;
    }

    public function hasManifest(string $id): bool
    {
        return isset($this->manifests[$id]);
    }

    public function getManifest(string $id): ?FeatureManifest
    {
        return $this->manifests[$id] ?? null;
    }

    public function getManifests(): array
    {
        $sorted = $this->manifests;
        uasort($sorted, static function (FeatureManifest $a, FeatureManifest $b): int {
            $cmp = $a->getPriority() <=> $b->getPriority();
            if ($cmp !== 0) {
                return $cmp;
            }
            return strcmp($a->getId(), $b->getId());
        });

        return $sorted;
    }

    public function getProvider(string $id, ?Container $container = null): FeatureProviderInterface
    {
        if (isset($this->providers[$id])) {
            return $this->providers[$id];
        }

        $manifest = $this->getManifest($id);
        if ($manifest === null) {
            throw new InvalidArgumentException("Feature manifest with ID '{$id}' not found.");
        }

        $class = $manifest->getProviderClass();
        if (!class_exists($class)) {
            throw new InvalidArgumentException("Provider class '{$class}' does not exist for feature '{$id}'.");
        }

        if ($container !== null && $container->has($class)) {
            $provider = $container->get($class);
        } else {
            $provider = new $class();
        }

        if (!$provider instanceof FeatureProviderInterface) {
            throw new InvalidArgumentException("Provider '{$class}' must implement FeatureProviderInterface.");
        }

        $this->providers[$id] = $provider;
        return $provider;
    }

    public function reset(): void
    {
        $this->manifests = [];
        $this->providers = [];
    }
}
