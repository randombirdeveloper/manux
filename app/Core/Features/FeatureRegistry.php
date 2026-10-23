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

    private bool $discovering = false;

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

    public function ensureDiscovered(): void
    {
        if ($this->discovering || !empty($this->manifests)) {
            return;
        }

        $this->discovering = true;
        try {
            FeatureDiscoverer::getInstance()->discover($this);
        } finally {
            $this->discovering = false;
        }
    }

    public function hasManifest(string $id): bool
    {
        $this->ensureDiscovered();
        return isset($this->manifests[$id]);
    }

    public function isActive(string $nameOrSlug): bool
    {
        $this->ensureDiscovered();
        if (isset($this->manifests[$nameOrSlug])) {
            return true;
        }

        $normalizedSearch = str_replace(['_', '-'], '', strtolower($nameOrSlug));
        foreach ($this->manifests as $id => $manifest) {
            $normalizedId = str_replace(['_', '-'], '', strtolower((string)$id));
            if ($id === $nameOrSlug || $normalizedId === $normalizedSearch) {
                return true;
            }
        }

        return false;
    }

    public function getManifest(string $id): ?FeatureManifest
    {
        $this->ensureDiscovered();
        return $this->manifests[$id] ?? null;
    }

    public function getManifests(): array
    {
        $this->ensureDiscovered();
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

    public function registerFeatures(Container $container): void
    {
        $this->ensureDiscovered();
        foreach ($this->getManifests() as $manifest) {
            $isCore = $manifest->getType() === FeatureType::MODULE;
            \App\Core\Isolation\CoreIsolationBoundary::guardExtensionPhase(
                $manifest->getId(),
                'feature.register',
                function () use ($manifest, $container): void {
                    $provider = $this->getProvider($manifest->getId(), $container);
                    $fileName = (new \ReflectionClass($provider))->getFileName();
                    $basePath = $fileName !== false ? dirname($fileName) : '';
                    $regContext = new \Framework\Engine\ExtensionRegistrationContext($container, $manifest->getId(), $basePath);
                    if ($provider instanceof \Framework\Contracts\Extension\ExtensionProviderInterface) {
                        $provider->register($regContext);
                    } elseif (method_exists($provider, 'register')) {
                        $refMethod = new \ReflectionMethod($provider, 'register');
                        $firstParam = $refMethod->getParameters()[0] ?? null;
                        $paramType = $firstParam?->getType();
                        $typeName = $paramType instanceof \ReflectionNamedType ? $paramType->getName() : '';
                        if ($typeName === Container::class || is_subclass_of($typeName, Container::class)) {
                            $provider->register($container);
                        } else {
                            $provider->register($regContext);
                        }
                    }
                },
                $isCore
            );
        }
    }

    public function getProvider(string $id, ?Container $container = null): object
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

        $this->providers[$id] = $provider;
        return $provider;
    }

    public function reset(): void
    {
        $this->manifests = [];
        $this->providers = [];
    }
}
