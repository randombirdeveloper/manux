<?php

declare(strict_types=1);

namespace App\Core\I18n;

use App\Core\Features\FeatureRegistry;
use Framework\Contracts\Extension\UniversalContributorInterface;

final class UniversalCatalog implements UniversalCatalogInterface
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
        $this->loadFromFiles();
        $this->loadFromFeatures();
    }

    public function registerSource(UniversalSource $source): void
    {
        $group = $source->getGroup();
        $featureId = $source->getFeatureId();
        $data = $source->getData();

        if (!isset($this->catalogs[$group])) {
            $this->catalogs[$group] = [];
        }

        $this->mergeData($group, $featureId, $data, $this->catalogs[$group], '');
    }

    public function has(string $key): bool
    {
        $this->ensureLoaded();
        return $this->resolvePath($key) !== null;
    }

    public function get(string $key, array $replace = []): mixed
    {
        $this->ensureLoaded();
        $value = $this->resolvePath($key);

        if ($value === null) {
            return null;
        }

        if (is_string($value) && !empty($replace)) {
            return $this->makeReplacements($value, $replace);
        }

        return $value;
    }

    public function getGroup(string $group): array
    {
        $this->ensureLoaded();
        return $this->catalogs[$group] ?? [];
    }

    public function hasGroup(string $group): bool
    {
        $this->ensureLoaded();
        return isset($this->catalogs[$group]);
    }

    public function all(): array
    {
        $this->ensureLoaded();
        return $this->catalogs;
    }

    public function reset(): void
    {
        $this->catalogs = [];
        $this->provenance = [];
        $this->loaded = false;
    }

    public function unregisterFeature(string $featureId): void
    {
        foreach ($this->provenance as $group => $entries) {
            foreach ($entries as $keyPath => $owner) {
                if ($owner !== $featureId) {
                    continue;
                }
                if (isset($this->catalogs[$group]) && array_key_exists($keyPath, $this->catalogs[$group])) {
                    unset($this->catalogs[$group][$keyPath]);
                } elseif (isset($this->catalogs[$group]) && is_array($this->catalogs[$group])) {
                    $this->removeKeyPath($this->catalogs[$group], explode('.', (string)$keyPath));
                }
                unset($this->provenance[$group][$keyPath]);
            }
            if (($this->catalogs[$group] ?? []) === []) {
                unset($this->catalogs[$group], $this->provenance[$group]);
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

    private function resolvePath(string $key): mixed
    {
        $parts = explode('.', $key);
        $group = array_shift($parts);

        if ($group === null || !isset($this->catalogs[$group])) {
            return null;
        }

        if (empty($parts)) {
            return $this->catalogs[$group];
        }

        $remainder = implode('.', $parts);
        if (is_array($this->catalogs[$group]) && array_key_exists($remainder, $this->catalogs[$group])) {
            return $this->catalogs[$group][$remainder];
        }

        $current = $this->catalogs[$group];
        foreach ($parts as $part) {
            if (is_array($current) && array_key_exists($part, $current)) {
                $current = $current[$part];
            } else {
                return null;
            }
        }

        return $current;
    }

    private function makeReplacements(string $template, array $replace): string
    {
        uksort($replace, static fn (string|int $left, string|int $right): int => strlen((string)$right) <=> strlen((string)$left));

        foreach ($replace as $key => $value) {
            $template = str_replace(
                [':' . $key, '{' . $key . '}'],
                (string)$value,
                $template
            );
        }

        return $template;
    }

    private function mergeData(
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
                $this->mergeData($group, $featureId, $value, $target[$key], $keyPath);
            } else {
                if (isset($this->provenance[$group][$keyPath])) {
                    $existingFeature = $this->provenance[$group][$keyPath];
                    if ($existingFeature !== $featureId) {
                        throw new UniversalCollisionException($group . '.' . $keyPath, $existingFeature, $featureId);
                    }
                }

                $target[$key] = $value;
                $this->provenance[$group][$keyPath] = $featureId;
            }
        }
    }

    private function loadFromFiles(): void
    {
        $universalDir = \App\Core\Path::base('resources/i18n/universal');
        if (!is_dir($universalDir)) {
            return;
        }

        $files = glob($universalDir . '/*.php') ?: [];
        foreach ($files as $file) {
            $group = pathinfo($file, PATHINFO_FILENAME);
            $this->registerSource(new UniversalSource('core', $group, [], $file));
        }

        $jsonFiles = glob($universalDir . '/*.json') ?: [];
        foreach ($jsonFiles as $file) {
            $group = pathinfo($file, PATHINFO_FILENAME);
            $decoded = json_decode((string)file_get_contents($file), true);
            if (is_array($decoded)) {
                $this->registerSource(new UniversalSource('core', $group, $decoded, $file));
            }
        }
    }

    private function loadFromFeatures(): void
    {
        $registry = FeatureRegistry::getDefaultInstance();
        $manifests = $registry->getManifests();

        foreach ($manifests as $manifest) {
            $provider = $registry->getProvider($manifest->getId());
            if ($provider instanceof UniversalContributorInterface || method_exists($provider, 'universal')) {
                foreach ($provider->universal() as $source) {
                    if ($source instanceof UniversalSource) {
                        $this->registerSource($source);
                    }
                }
            }
        }
    }
}
