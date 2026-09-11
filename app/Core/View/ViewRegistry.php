<?php

declare(strict_types=1);

namespace App\Core\View;

final class ViewRegistry
{
    private static ?self $defaultInstance = null;

    private array $sources = [];

    private array $aliasMap = [];

    private array $slots = [];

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

    public function registerSource(ViewSource $source): void
    {
        $this->sources[$source->getNamespace()] = $source;
        foreach ($source->getLegacyAliases() as $alias) {
            $this->aliasMap[$alias] = $source;
        }
    }

    public function unregisterPlugin(string $pluginId): void
    {
        $this->ensureLoaded();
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
                static fn(ViewSlotContribution $c): bool => $c->getPluginId() !== $pluginId
            );
        }
    }

    public function hasNamespace(string $namespace): bool
    {
        $this->ensureLoaded();
        return isset($this->sources[$namespace]);
    }

    public function getSourceByNamespace(string $namespace): ?ViewSource
    {
        $this->ensureLoaded();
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
        usort($contributions, static fn(ViewSlotContribution $a, ViewSlotContribution $b): int => $a->getPriority() <=> $b->getPriority());

        $output = '';
        foreach ($contributions as $contribution) {
            $output .= $contribution->render();
        }

        return $output;
    }

    public function reset(): void
    {
        $this->sources = [];
        $this->aliasMap = [];
        $this->slots = [];
        $this->loaded = false;
    }

    private bool $loaded = false;

    private function ensureLoaded(): void
    {
        if ($this->loaded) {
            return;
        }

        $this->loaded = true;
        $this->loadFromFeatures();
    }

    private function loadFromFeatures(): void
    {
        $registry = \App\Core\Features\FeatureRegistry::getDefaultInstance();
        $manifests = $registry->getManifests();

        if (empty($manifests)) {
            $this->loadBootstrapManifests();
            $manifests = $registry->getManifests();
        }

        foreach ($manifests as $manifest) {
            $provider = $registry->getProvider($manifest->getId());
            foreach ($provider->views() as $viewSource) {
                if ($viewSource instanceof ViewSource) {
                    $this->registerSource($viewSource);
                }
            }
        }
    }

    private function loadBootstrapManifests(): void
    {
        $registry = \App\Core\Features\FeatureRegistry::getDefaultInstance();
        $pluginManifests = glob(\App\Core\Path::app('Plugins/*/manifest.php')) ?: [];
        foreach ($pluginManifests as $manifestFile) {
            $manifest = \App\Core\ConfigLoader::loadFile($manifestFile);
            if ($manifest instanceof \App\Core\Features\FeatureManifest && !$registry->hasManifest($manifest->getId())) {
                $registry->registerManifest($manifest);
            }
        }
    }
}
