<?php

declare(strict_types=1);

namespace App\Core\View;

final class ViewSource
{
    private string $pluginId;
    private string $namespace;
    private string $directory;
    private array $legacyAliases;

    public function __construct(
        string $pluginId,
        string $namespace,
        string $directory,
        array $legacyAliases = []
    ) {
        $this->pluginId = $pluginId;
        $this->namespace = $namespace;
        $this->directory = rtrim($directory, '/\\');
        $this->legacyAliases = $legacyAliases;
    }

    public function getPluginId(): string
    {
        return $this->pluginId;
    }

    public function getNamespace(): string
    {
        return $this->namespace;
    }

    public function getDirectory(): string
    {
        return $this->directory;
    }

    public function getLegacyAliases(): array
    {
        return $this->legacyAliases;
    }
}
