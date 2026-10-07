<?php

declare(strict_types=1);

namespace App\Plugins;

use App\Core\Container;
use App\Settings\SettingsSchemaManager;
use App\Core\View\ViewRegistry;

class PluginStateRegistry
{
    private array $disabledPlugins = [];
    private bool $disabledPluginsLoaded = false;

    public function __construct(
        private readonly Container $container
    ) {
    }

    public function normalizePluginIdentifier(string $identifier): string
    {
        return str_replace(['_', '-'], '', strtolower(trim($identifier)));
    }

    public function loadDisabledPlugins(): array
    {
        if ($this->disabledPluginsLoaded) {
            return $this->disabledPlugins;
        }

        try {
            $settings = $this->container->has(SettingsSchemaManager::class)
                ? $this->container->get(SettingsSchemaManager::class)
                : new SettingsSchemaManager();
            $raw = $settings->getSetting('disabled_plugins', '[]');
            $decoded = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : []);
            if (is_array($decoded)) {
                $this->disabledPlugins = array_values(array_unique(array_filter($decoded, 'is_string')));
                $this->disabledPluginsLoaded = true;
                return $this->disabledPlugins;
            }
        } catch (\Throwable) {
            $this->disabledPluginsLoaded = true;
            return $this->disabledPlugins;
        }

        $this->disabledPluginsLoaded = true;
        return $this->disabledPlugins;
    }

    public function saveDisabledPlugins(array $disabled): void
    {
        $this->disabledPlugins = array_values(array_unique(array_filter($disabled, 'is_string')));
        $this->disabledPluginsLoaded = true;
        $json = json_encode($this->disabledPlugins);

        try {
            $settings = $this->container->has(SettingsSchemaManager::class)
                ? $this->container->get(SettingsSchemaManager::class)
                : new SettingsSchemaManager();
            $settings->updateSetting('disabled_plugins', $json);
        } catch (\Throwable) {
            $this->disabledPluginsLoaded = true;
        }
    }

    public function getDisabledPlugins(): array
    {
        return $this->loadDisabledPlugins();
    }

    public function isPluginDisabled(string $nameOrSlug, ?PluginInterface $plugin = null): bool
    {
        $this->loadDisabledPlugins();
        if (empty($this->disabledPlugins)) {
            return false;
        }

        $searchNormalized = $this->normalizePluginIdentifier($nameOrSlug);
        foreach ($this->disabledPlugins as $item) {
            if ($item === $nameOrSlug || $this->normalizePluginIdentifier($item) === $searchNormalized) {
                return true;
            }
        }

        if ($plugin !== null) {
            $slug = is_callable([$plugin, 'getSlug']) ? (string)$plugin->getSlug() : '';
            $name = $plugin->getName();
            $normSlug = $this->normalizePluginIdentifier($slug);
            $normName = $this->normalizePluginIdentifier($name);
            foreach ($this->disabledPlugins as $item) {
                $normItem = $this->normalizePluginIdentifier($item);
                if ($item === $slug || $item === $name || $normItem === $normSlug || $normItem === $normName) {
                    return true;
                }
            }
        }

        return false;
    }

    public function disablePlugin(string $nameOrSlug, ?PluginInterface $plugin = null): bool
    {
        $slug = ($plugin !== null && method_exists($plugin, 'getSlug')) ? (string)$plugin->getSlug() : $nameOrSlug;

        $this->loadDisabledPlugins();
        if (!$this->isPluginDisabled($slug, $plugin)) {
            $this->disabledPlugins[] = $slug;
            $this->saveDisabledPlugins($this->disabledPlugins);
        }

        if ($plugin !== null) {
            ViewRegistry::getDefaultInstance()->unregisterPlugin($slug);
            ViewRegistry::getDefaultInstance()->unregisterPlugin($nameOrSlug);
            if (method_exists($plugin, 'detach')) {
                $plugin->detach();
            }
        }

        return true;
    }

    public function enablePlugin(string $nameOrSlug, ?PluginInterface $plugin = null): bool
    {
        $this->loadDisabledPlugins();
        $searchNorm = $this->normalizePluginIdentifier($nameOrSlug);
        $slug = ($plugin !== null && method_exists($plugin, 'getSlug')) ? (string)$plugin->getSlug() : $nameOrSlug;
        $name = $plugin !== null ? $plugin->getName() : '';
        $slugNorm = $this->normalizePluginIdentifier($slug);
        $nameNorm = $this->normalizePluginIdentifier($name);

        $this->disabledPlugins = array_values(array_filter($this->disabledPlugins, function ($item) use ($nameOrSlug, $searchNorm, $slug, $slugNorm, $name, $nameNorm) {
            $normItem = $this->normalizePluginIdentifier($item);
            return $item !== $nameOrSlug && $normItem !== $searchNorm && $item !== $slug && $normItem !== $slugNorm && $item !== $name && $normItem !== $nameNorm;
        }));
        $this->saveDisabledPlugins($this->disabledPlugins);

        if ($plugin !== null) {
            $plugin->boot($this->container);
            ViewRegistry::getDefaultInstance()->reset();
        }

        return true;
    }

    public function reset(): void
    {
        $this->disabledPlugins = [];
        $this->disabledPluginsLoaded = true;
        $this->saveDisabledPlugins([]);
    }
}
