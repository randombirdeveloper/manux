<?php

declare(strict_types=1);

namespace App\Core\View;

final class ViewRegistry
{
    private static ?self $defaultInstance = null;

    private array $sources = [];

    private array $aliasMap = [];

    private array $slots = [];

    private int $version = 0;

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

    public function getVersion(): int
    {
        return $this->version;
    }

    public function markExtensionManaged(): void
    {
        $this->hasExtensionSources = true;
    }

    public function registerSource(ViewSource $source): void
    {
        $this->hasExtensionSources = true;
        $this->version++;
        $this->sources[$source->getNamespace()] = $source;
        foreach ($source->getLegacyAliases() as $alias) {
            $this->aliasMap[$alias] = $source;
        }
    }

    public function unregisterPlugin(string $pluginId): void
    {
        $this->ensureLoaded();
        $this->version++;
        foreach ($this->sources as $namespace => $source) {
            if ($source->getPluginId() === $pluginId) {
                foreach ($source->getLegacyAliases() as $alias) {
                    unset($this->aliasMap[$alias]);
                }
                unset($this->sources[$namespace]);
            }
        }

        foreach ($this->slots as $slot => $contributions) {
            $this->slots[$slot] = array_filter(
                $contributions,
                static fn (ViewSlotContribution $c): bool => $c->getPluginId() !== $pluginId
            );
        }
    }

    public function hasNamespace(string $namespace): bool
    {
        $this->ensureLoaded();
        if (isset($this->sources[$namespace])) {
            return true;
        }
        if (!$this->hasExtensionSources && !$this->featuresLoaded) {
            $this->loadFromFeatures();
        }
        return isset($this->sources[$namespace]);
    }

    public function getSourceByNamespace(string $namespace): ?ViewSource
    {
        $this->ensureLoaded();
        if (isset($this->sources[$namespace])) {
            return $this->sources[$namespace];
        }
        if (!$this->hasExtensionSources && !$this->featuresLoaded) {
            $this->loadFromFeatures();
        }
        return $this->sources[$namespace] ?? null;
    }

    public function getSourceByAlias(string $alias): ?ViewSource
    {
        $this->ensureLoaded();
        return $this->aliasMap[$alias] ?? null;
    }

    public function registerSlot(ViewSlotContribution $contribution): void
    {
        $slot = $contribution->getSlot();
        if (!isset($this->slots[$slot])) {
            $this->slots[$slot] = [];
        }

        $this->slots[$slot][] = $contribution;
    }

    public function renderSlot(string $slot): string
    {
        if (!isset($this->slots[$slot]) || empty($this->slots[$slot])) {
            return '';
        }

        $contributions = $this->slots[$slot];
        usort($contributions, static fn (ViewSlotContribution $a, ViewSlotContribution $b): int => $a->getPriority() <=> $b->getPriority());

        $output = '';
        foreach ($contributions as $contribution) {
            $output .= $contribution->render();
        }

        return $output;
    }

    public function reset(): void
    {
        $this->version++;
        $this->sources = [];
        $this->aliasMap = [];
        $this->slots = [];
        $this->loaded = false;
        $this->hasExtensionSources = false;
        $this->featuresLoaded = false;
    }

    private bool $loaded = false;

    private bool $hasExtensionSources = false;

    private bool $featuresLoaded = false;

    private function ensureLoaded(): void
    {
        if ($this->loaded) {
            return;
        }

        $this->loaded = true;
        if ($this->hasExtensionSources) {
            return;
        }

        $this->loadFromFeatures();
    }

    public function loadFromFeatures(string $onlyExtension = ''): void
    {
        if ($onlyExtension === '') {
            $this->featuresLoaded = true;
        }
        $registry = \App\Core\Features\FeatureRegistry::getDefaultInstance();
        $manifests = $registry->getManifests();

        if (empty($manifests)) {
            $this->loadBootstrapManifests();
            $manifests = $registry->getManifests();
        }

        $ids = $onlyExtension !== '' ? ($registry->hasManifest($onlyExtension) ? [$onlyExtension] : []) : array_map(static fn ($m) => $m->getId(), $manifests);
        foreach ($ids as $id) {
            $provider = $registry->getProvider($id);
            if ($provider instanceof \Framework\Contracts\Extension\ViewContributorInterface || method_exists($provider, 'views')) {
                foreach ($provider->views() as $viewSource) {
                    if ($viewSource instanceof ViewSource) {
                        $this->registerSource($viewSource);
                    }
                }
            }
        }
    }

    private function loadBootstrapManifests(): void
    {
        $registry = \App\Core\Features\FeatureRegistry::getDefaultInstance();
        \App\Core\Features\FeatureDiscoverer::getInstance()->discover($registry);
    }
}
