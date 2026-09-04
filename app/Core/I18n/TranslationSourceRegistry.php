<?php

declare(strict_types=1);

namespace App\Core\I18n;

use App\Core\Features\FeatureRegistry;

final class TranslationSourceRegistry
{
    private static ?self $defaultInstance = null;

    private array $catalogs = [];

    private array $provenance = [];

    private bool $loaded = false;

    public static function getDefaultInstance(): self
    {
        if (self::$defaultInstance === null) {
            self::$defaultInstance = new self();
            self::$defaultInstance->ensureLoaded();
        }

        return self::$defaultInstance;
    }

    public static function setDefaultInstance(?self $instance): void
    {
        self::$defaultInstance = $instance;
    }

    public function ensureLoaded(): void
    {
        if ($this->loaded) {
            return;
        }

        $this->loaded = true;
        $this->loadFromFeatures();
    }

    public function registerSource(TranslationSource $source): void
    {
        $locale = $source->getLocale();
        $group = $source->getGroup();
        $featureId = $source->getFeatureId();
        $data = $source->getData();

        if (!isset($this->catalogs[$locale][$group])) {
            $this->catalogs[$locale][$group] = [];
        }

        $this->mergeData($locale, $group, $featureId, $data, $this->catalogs[$locale][$group], '');
    }

    public function getGroup(string $locale, string $group): array
    {
        $this->ensureLoaded();
        return $this->catalogs[$locale][$group] ?? [];
    }

    public function hasGroup(string $locale, string $group): bool
    {
        $this->ensureLoaded();
        return isset($this->catalogs[$locale][$group]);
    }

    public function all(string $locale): array
    {
        $this->ensureLoaded();
        return $this->catalogs[$locale] ?? [];
    }

    public function reset(): void
    {
        $this->catalogs = [];
        $this->provenance = [];
        $this->loaded = false;
    }

    private function mergeData(
        string $locale,
        string $group,
        string $featureId,
        array $incoming,
        array &$target,
        string $prefix
    ): void {
        foreach ($incoming as $key => $value) {
            $keyPath = $prefix === '' ? (string)$key : $prefix . '.' . $key;

            if (is_array($value)) {
                if (!isset($target[$key]) || !is_array($target[$key])) {
                    $target[$key] = [];
                }
                $this->mergeData($locale, $group, $featureId, $value, $target[$key], $keyPath);
            } else {
                if (isset($this->provenance[$locale][$group][$keyPath])) {
                    $existingFeature = $this->provenance[$locale][$group][$keyPath];
                    if ($existingFeature !== $featureId) {
                        throw new TranslationCollisionException($group . '.' . $keyPath, $existingFeature, $featureId);
                    }
                }

                $target[$key] = $value;
                $this->provenance[$locale][$group][$keyPath] = $featureId;
            }
        }
    }

    private function loadFromFeatures(): void
    {
        $this->loadSharedTranslations();

        $registry = FeatureRegistry::getDefaultInstance();
        $manifests = $registry->getManifests();

        if (empty($manifests)) {
            $this->loadBootstrapManifests();
            $manifests = $registry->getManifests();
        }

        foreach ($manifests as $manifest) {
            $provider = $registry->getProvider($manifest->getId());
            foreach ($provider->translations() as $translation) {
                if ($translation instanceof TranslationSource) {
                    $this->registerSource($translation);
                }
            }
        }
    }

    private function loadSharedTranslations(): void
    {
        $sharedDir = dirname(__DIR__, 2) . '/Shared/Resources/lang';
        if (!is_dir($sharedDir)) {
            return;
        }

        $locales = ['en', 'tr', 'de'];
        foreach ($locales as $locale) {
            $localeDir = $sharedDir . '/' . $locale;
            if (!is_dir($localeDir)) {
                continue;
            }

            $files = glob($localeDir . '/*.php') ?: [];
            foreach ($files as $file) {
                $group = pathinfo($file, PATHINFO_FILENAME);
                $this->registerSource(new TranslationSource('shared', $locale, $group, [], $file));
            }
        }
    }

    private function loadBootstrapManifests(): void
    {
        $registry = FeatureRegistry::getDefaultInstance();
        $modulesConfigFile = dirname(__DIR__, 3) . '/config/modules.php';
        if (file_exists($modulesConfigFile)) {
            $providers = require $modulesConfigFile;
            if (is_array($providers)) {
                foreach ($providers as $providerClass) {
                    if (is_string($providerClass) && class_exists($providerClass) && method_exists($providerClass, 'manifest')) {
                        $manifest = $providerClass::manifest();
                        if ($manifest instanceof \App\Core\Features\FeatureManifest && !$registry->hasManifest($manifest->getId())) {
                            $registry->registerManifest($manifest);
                        }
                    }
                }
            }
        }

        $pluginManifests = glob(dirname(__DIR__, 3) . '/app/Plugins/*/manifest.php') ?: [];
        foreach ($pluginManifests as $manifestFile) {
            $manifest = require $manifestFile;
            if ($manifest instanceof \App\Core\Features\FeatureManifest && !$registry->hasManifest($manifest->getId())) {
                $registry->registerManifest($manifest);
            }
        }
    }
}
