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

    public function unregisterFeature(string $featureId): void
    {
        foreach ($this->provenance as $locale => $groups) {
            foreach ($groups as $group => $entries) {
                foreach ($entries as $keyPath => $owner) {
                    if ($owner !== $featureId) {
                        continue;
                    }
                    $this->removeKeyPath($this->catalogs[$locale][$group], explode('.', $keyPath));
                    unset($this->provenance[$locale][$group][$keyPath]);
                }
                if (($this->catalogs[$locale][$group] ?? []) === []) {
                    unset($this->catalogs[$locale][$group], $this->provenance[$locale][$group]);
                }
            }
        }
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

        foreach ($manifests as $manifest) {
            $provider = $registry->getProvider($manifest->getId());
            if ($provider instanceof \Framework\Contracts\Extension\TranslationContributorInterface || method_exists($provider, 'translations')) {
                foreach ($provider->translations() as $translation) {
                    if ($translation instanceof TranslationSource) {
                        $this->registerSource($translation);
                    }
                }
            }
        }
    }

    private function removeKeyPath(array &$catalog, array $segments): void
    {
        $key = array_shift($segments);
        if ($key === null || !array_key_exists($key, $catalog)) {
            return;
        }
        if ($segments === []) {
            unset($catalog[$key]);
            return;
        }
        if (is_array($catalog[$key])) {
            $this->removeKeyPath($catalog[$key], $segments);
            if ($catalog[$key] === []) {
                unset($catalog[$key]);
            }
        }
    }

    private function loadSharedTranslations(): void
    {
        $sharedDir = \App\Core\Path::app('Shared/Resources/lang');
        if (!is_dir($sharedDir)) {
            return;
        }

        $locales = supported_locales();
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
}
