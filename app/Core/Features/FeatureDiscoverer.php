<?php

declare(strict_types=1);

namespace App\Core\Features;

use App\Core\ConfigLoader;
use App\Core\Path;

final class FeatureDiscoverer
{
    private static ?self $instance = null;

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public static function setInstance(?self $instance): void
    {
        self::$instance = $instance;
    }

    public function discover(FeatureRegistry $registry): void
    {
        $this->discoverModules($registry);
        $this->discoverPlugins($registry);
    }

    public function discoverModules(FeatureRegistry $registry): void
    {
        $disabled = $this->getDisabledModules();

        $moduleExtensions = glob(Path::app('Modules/*/extension.json')) ?: [];
        foreach ($moduleExtensions as $extensionFile) {
            $this->registerFromExtensionJson($extensionFile, $registry, $disabled);
        }

        $moduleManifests = glob(Path::app('Modules/*/manifest.php')) ?: [];
        foreach ($moduleManifests as $manifestFile) {
            $manifest = ConfigLoader::loadFile($manifestFile);
            if ($manifest instanceof FeatureManifest && !in_array($manifest->getId(), $disabled, true) && !$registry->hasManifest($manifest->getId())) {
                $registry->registerManifest($manifest);
            }
        }
    }

    public function discoverPlugins(FeatureRegistry $registry): void
    {
        $internalPluginExtensions = glob(Path::app('Plugins/*/extension.json')) ?: [];
        foreach ($internalPluginExtensions as $extensionFile) {
            $this->registerFromExtensionJson($extensionFile, $registry);
        }

        $externalPluginExtensions = glob(Path::base('plugins/*/extension.json')) ?: [];
        foreach ($externalPluginExtensions as $extensionFile) {
            $this->registerFromExtensionJson($extensionFile, $registry);
        }

        $internalPluginManifests = glob(Path::app('Plugins/*/manifest.php')) ?: [];
        foreach ($internalPluginManifests as $manifestFile) {
            $manifest = ConfigLoader::loadFile($manifestFile);
            if ($manifest instanceof FeatureManifest && !$registry->hasManifest($manifest->getId())) {
                $registry->registerManifest($manifest);
            }
        }

        $externalPluginManifests = glob(Path::base('plugins/*/manifest.php')) ?: [];
        foreach ($externalPluginManifests as $manifestFile) {
            $manifest = ConfigLoader::loadFile($manifestFile);
            if ($manifest instanceof FeatureManifest && !$registry->hasManifest($manifest->getId())) {
                $registry->registerManifest($manifest);
            }
        }
    }

    private function registerFromExtensionJson(string $jsonPath, FeatureRegistry $registry, array $disabled = []): void
    {
        if (!file_exists($jsonPath)) {
            return;
        }

        $content = file_get_contents($jsonPath);
        if ($content === false) {
            return;
        }

        $data = json_decode($content, true);
        if (!is_array($data)) {
            return;
        }

        $id = $data['id'] ?? null;
        if (is_string($id) && in_array($id, $disabled, true)) {
            return;
        }

        $providerClass = $data['provider'] ?? null;
        if (is_string($providerClass) && in_array($providerClass, $disabled, true)) {
            return;
        }

        if (is_string($providerClass) && class_exists($providerClass)) {
            if (method_exists($providerClass, 'manifest')) {
                $manifest = $providerClass::manifest();
                if ($manifest instanceof FeatureManifest && !$registry->hasManifest($manifest->getId())) {
                    $registry->registerManifest($manifest);
                }
            } else {
                $featureType = ($data['type'] ?? '') === 'plugin' ? FeatureType::PLUGIN : FeatureType::MODULE;
                $featureManifest = new FeatureManifest(
                    id: (string)$id,
                    type: $featureType,
                    providerClass: $providerClass,
                    priority: (int)($data['priority'] ?? 100)
                );
                if (!$registry->hasManifest($featureManifest->getId())) {
                    $registry->registerManifest($featureManifest);
                }
            }
        }
    }

    private function getDisabledModules(): array
    {
        $modulesConfigFile = Path::modulesConfig();
        if (!file_exists($modulesConfigFile)) {
            return [];
        }

        $config = ConfigLoader::loadFile($modulesConfigFile);
        if (!is_array($config)) {
            return [];
        }

        return is_array($config['disabled'] ?? null) ? $config['disabled'] : [];
    }
}
