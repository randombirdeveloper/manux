<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

final class ManifestResources
{
    private ?array $config;
    private array $routes;
    private array $translations;
    private array $views;
    private array $assets;

    public function __construct(
        ?array $config = null,
        array $routes = [],
        array $translations = [],
        array $views = [],
        array $assets = []
    ) {
        $this->config = $config;
        $this->routes = $routes;
        $this->translations = $translations;
        $this->views = $views;
        $this->assets = $assets;
    }

    public function getConfig(): ?array
    {
        return $this->config;
    }

    public function getConfigPath(): ?string
    {
        return isset($this->config['path']) && is_string($this->config['path']) ? $this->config['path'] : null;
    }

    public function getRoutes(): array
    {
        return $this->routes;
    }

    public function getTranslations(): array
    {
        return $this->translations;
    }

    public function getViews(): array
    {
        return $this->views;
    }

    public function getAssets(): array
    {
        return $this->assets;
    }

    public function toArray(): array
    {
        $result = [];
        if ($this->config !== null) {
            $result['config'] = $this->config;
        }
        if (!empty($this->routes)) {
            $result['routes'] = $this->routes;
        }
        if (!empty($this->translations)) {
            $result['translations'] = $this->translations;
        }
        if (!empty($this->views)) {
            $result['views'] = $this->views;
        }
        if (!empty($this->assets)) {
            $result['assets'] = $this->assets;
        }
        return $result;
    }
}
