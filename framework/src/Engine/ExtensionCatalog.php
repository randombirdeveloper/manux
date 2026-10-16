<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionType;
use Framework\Engine\Exception\DuplicateExtensionException;

final class ExtensionCatalog
{
    private array $manifests = [];

    public function add(ExtensionManifest $manifest): self
    {
        $id = $manifest->getId();
        if (isset($this->manifests[$id])) {
            throw new DuplicateExtensionException('Duplicate extension manifest id in catalog: ' . $id);
        }

        $this->manifests[$id] = $manifest;
        return $this;
    }

    public function get(string $id): ?ExtensionManifest
    {
        return $this->manifests[$id] ?? null;
    }

    public function has(string $id): bool
    {
        return isset($this->manifests[$id]);
    }

    public function all(): array
    {
        return $this->manifests;
    }

    public function getModules(): array
    {
        return array_filter($this->manifests, fn(ExtensionManifest $m) => $m->getType() === ExtensionType::MODULE);
    }

    public function getPlugins(): array
    {
        return array_filter($this->manifests, fn(ExtensionManifest $m) => $m->getType() === ExtensionType::PLUGIN);
    }

    public function getThemes(): array
    {
        return array_filter($this->manifests, fn(ExtensionManifest $m) => $m->getType() === ExtensionType::THEME);
    }

    public function getPlatform(): array
    {
        return array_filter($this->manifests, fn(ExtensionManifest $m) => $m->getType() === ExtensionType::PLATFORM);
    }

    public function count(): int
    {
        return count($this->manifests);
    }
}
