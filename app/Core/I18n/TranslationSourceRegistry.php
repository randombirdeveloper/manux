<?php

declare(strict_types=1);

namespace App\Core\I18n;

use App\Core\Features\FeatureRegistry;

final class TranslationSourceRegistry
{
    private static ?self $defaultInstance = null;

    private array $catalogs = [];

    private array $provenance = [];

    private array $pendingSources = [];

    private bool $loaded = false;

    private bool $hasExtensionSources = false;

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

    public function ensureLoaded(): void
    {
        if ($this->loaded) {
            return;
        }

        $this->loaded = true;
        if ($this->hasExtensionSources) {
            $this->loadSharedTranslations();
            return;
        }

        $this->loadFromFeatures();
    }

    public function registerSource(TranslationSource $source): void
    {
        $locale = $source->getLocale();
        $group = $source->getGroup();
        $featureId = $source->getFeatureId();
        $path = $source->getPath();

        if ($featureId !== 'shared') {
            $this->hasExtensionSources = true;
        }

        if ($path !== null && $path !== '') {
            $dedupKey = $featureId . ':' . $path;
            $this->pendingSources[$locale][$group][$dedupKey] = $source;
            return;
        }

        $this->resolveGroupSources($locale, $group);
        $data = $source->getData();

        if (!isset($this->catalogs[$locale][$group])) {
            $this->catalogs[$locale][$group] = [];
        }

        $this->mergeData($locale, $group, $featureId, $data, $this->catalogs[$locale][$group], '');
    }

    public function getGroup(string $locale, string $group): array
    {
        $this->ensureLoaded();
        $this->resolveGroupSources($locale, $group);
        return $this->catalogs[$locale][$group] ?? [];
    }

    public function hasGroup(string $locale, string $group): bool
    {
        $this->ensureLoaded();
        if (!empty($this->pendingSources[$locale][$group])) {
            return true;
        }
        return isset($this->catalogs[$locale][$group]);
    }

    public function all(string $locale): array
    {
        $this->ensureLoaded();
        if (!empty($this->pendingSources[$locale])) {
            foreach (array_keys($this->pendingSources[$locale]) as $group) {
                $this->resolveGroupSources($locale, (string)$group);
            }
        }
        return $this->catalogs[$locale] ?? [];
    }

    public function reset(): void
    {
        $this->catalogs = [];
        $this->provenance = [];
        $this->pendingSources = [];
        $this->loaded = false;
        $this->hasExtensionSources = false;
    }

    public function unregisterFeature(string $featureId): void
    {
        foreach ($this->pendingSources as $locale => $groups) {
            foreach ($groups as $group => $sources) {
                foreach ($sources as $dedupKey => $source) {
                    if ($source->getFeatureId() === $featureId) {
                        unset($this->pendingSources[$locale][$group][$dedupKey]);
                    }
                }
                if (empty($this->pendingSources[$locale][$group])) {
                    unset($this->pendingSources[$locale][$group]);
                }
            }
        }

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

    private function resolveGroupSources(string $locale, string $group): void
    {
        if (empty($this->pendingSources[$locale][$group])) {
            return;
        }

        $sources = $this->pendingSources[$locale][$group];
        unset($this->pendingSources[$locale][$group]);

        if (!isset($this->catalogs[$locale][$group])) {
            $this->catalogs[$locale][$group] = [];
        }

        foreach ($sources as $source) {
            $data = $source->getData();
            $this->mergeData($locale, $group, $source->getFeatureId(), $data, $this->catalogs[$locale][$group], '');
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
