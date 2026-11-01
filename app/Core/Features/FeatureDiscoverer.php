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

    private static ?array $diskCache = null;
    private static bool $diskDirty = false;

    public function discover(FeatureRegistry $registry): void
    {
        $this->discoverModules($registry);
        $this->discoverPlugins($registry);
        self::persistDiskCacheIfNeeded();
    }

    public function discoverModules(FeatureRegistry $registry): void
    {
        $disabled = $this->getDisabledModules();

        $moduleExtensions = glob(Path::app('Modules/*/extension.json')) ?: [];
        foreach ($moduleExtensions as $extensionFile) {
            $this->registerFromExtensionJson($extensionFile, $registry, $disabled);
        }
        self::persistDiskCacheIfNeeded();
    }

    public function discoverPlugins(FeatureRegistry $registry): void
    {
        $internalPluginExtensions = glob(Path::app('Plugins/*/extension.json')) ?: [];
        foreach ($internalPluginExtensions as $extensionFile) {
            $this->registerFromExtensionJson($extensionFile, $registry);
        }
        self::persistDiskCacheIfNeeded();
    }

    private function registerFromExtensionJson(string $jsonPath, FeatureRegistry $registry, array $disabled = []): void
    {
        if (!file_exists($jsonPath)) {
            return;
        }

        $mtime = (int)@filemtime($jsonPath);
        $cacheKey = $jsonPath . ':' . $mtime;
        $cache = self::getDiskCache();

        if (isset($cache[$cacheKey]) && is_array($cache[$cacheKey])) {
            $cached = $cache[$cacheKey];
            $id = (string)($cached['id'] ?? '');
            $providerClass = (string)($cached['provider'] ?? '');
            if ($id === '' || $providerClass === '' || in_array($id, $disabled, true) || in_array($providerClass, $disabled, true)) {
                return;
            }
            if (!$registry->hasManifest($id)) {
                $type = ($cached['type'] ?? '') === 'plugin' ? FeatureType::PLUGIN : FeatureType::MODULE;
                $registry->registerManifest(new FeatureManifest($id, $type, $providerClass, (int)($cached['priority'] ?? 100)));
            }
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
                if ($manifest instanceof FeatureManifest) {
                    self::$diskCache[$cacheKey] = [
                        'id' => $manifest->getId(),
                        'type' => $manifest->getType()->value,
                        'provider' => $manifest->getProviderClass(),
                        'priority' => $manifest->getPriority(),
                    ];
                    self::$diskDirty = true;
                    if (!$registry->hasManifest($manifest->getId())) {
                        $registry->registerManifest($manifest);
                    }
                }
            } else {
                $featureType = ($data['type'] ?? '') === 'plugin' ? FeatureType::PLUGIN : FeatureType::MODULE;
                $priority = (int)($data['priority'] ?? 100);
                $featureManifest = new FeatureManifest(
                    id: (string)$id,
                    type: $featureType,
                    providerClass: $providerClass,
                    priority: $priority
                );
                self::$diskCache[$cacheKey] = [
                    'id' => $featureManifest->getId(),
                    'type' => $featureType->value,
                    'provider' => $providerClass,
                    'priority' => $priority,
                ];
                self::$diskDirty = true;
                if (!$registry->hasManifest($featureManifest->getId())) {
                    $registry->registerManifest($featureManifest);
                }
            }
        }
    }

    private static function getDiskCache(): array
    {
        if (self::$diskCache !== null) {
            return self::$diskCache;
        }
        $file = Path::storage('framework/cache/feature-manifests.cache.php');
        if (is_file($file)) {
            $loaded = \App\Core\FileLoader::load($file);
            if (is_array($loaded)) {
                return self::$diskCache = $loaded;
            }
        }
        return self::$diskCache = [];
    }

    private static function persistDiskCacheIfNeeded(): void
    {
        if (!self::$diskDirty || self::$diskCache === null) {
            return;
        }
        self::$diskDirty = false;
        $dir = Path::storage('framework/cache');
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return;
        }
        $file = $dir . '/feature-manifests.cache.php';
        $tmp = $file . '.' . getmypid() . '.tmp';
        $code = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export(self::$diskCache, true) . ";\n";
        if (@file_put_contents($tmp, $code, LOCK_EX) !== false) {
            @rename($tmp, $file);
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
