<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionType;
use Framework\Contracts\Extension\ManifestContributions;
use Framework\Contracts\Extension\ManifestResources;
use InvalidArgumentException;

final class ManifestHydrator
{
    public function hydrate(array $data, string $basePath = ''): ExtensionManifest
    {
        $id = (string)($data['id'] ?? '');
        if ($id === '') {
            throw new InvalidArgumentException('Manifest missing required id field.');
        }

        $name = (string)($data['name'] ?? $id);
        $typeString = (string)($data['type'] ?? 'plugin');
        $type = ExtensionType::tryFrom($typeString) ?? ExtensionType::PLUGIN;
        $version = (string)($data['version'] ?? '1.0.0');
        $contractVersion = (string)($data['contractVersion'] ?? '4.0');
        $provider = (string)($data['provider'] ?? '');
        $sharedProvider = (bool)($data['sharedProvider'] ?? false);

        $activation = (array)($data['activation'] ?? [
            'mode' => $type === ExtensionType::PLATFORM ? 'always' : 'opt_in',
            'mutable' => $type !== ExtensionType::PLATFORM,
        ]);

        $dependencies = (array)($data['dependencies'] ?? [
            'required' => [],
            'optional' => [],
            'conflicts' => [],
        ]);
        if (!isset($dependencies['required'])) {
            $dependencies['required'] = [];
        }
        if (!isset($dependencies['optional'])) {
            $dependencies['optional'] = [];
        }
        if (!isset($dependencies['conflicts'])) {
            $dependencies['conflicts'] = [];
        }

        $autoload = (array)($data['autoload'] ?? []);
        $admin = (array)($data['admin'] ?? []);
        $capabilities = (array)($data['capabilities'] ?? []);
        $requires = (array)($data['requires'] ?? []);
        $integrity = (array)($data['integrity'] ?? []);
        $resolvedBasePath = $basePath !== '' ? $basePath : (string)($data['basePath'] ?? '');

        $rawResources = (array)($data['resources'] ?? []);
        $resources = $this->hydrateResources($rawResources);

        $rawContributions = (array)($data['contributions'] ?? []);
        $contributions = $this->hydrateContributions($rawContributions);
        $migration = (array)($data['migration'] ?? []);
        $author = (string)($data['author'] ?? '');
        $description = (string)($data['description'] ?? '');
        $theme = isset($data['theme']) && is_array($data['theme']) ? $data['theme'] : null;

        return new ExtensionManifest(
            $id,
            $name,
            $type,
            $version,
            $contractVersion,
            $provider,
            $activation,
            $dependencies,
            $resources,
            $contributions,
            $autoload,
            $admin,
            $capabilities,
            $requires,
            $integrity,
            $resolvedBasePath,
            $sharedProvider,
            $migration,
            $author,
            $description,
            $theme
        );
    }

    public function hydrateCollection(array $rawList): array
    {
        $manifests = [];
        foreach ($rawList as $key => $item) {
            if ($item instanceof ExtensionManifest) {
                $manifests[$item->getId()] = $item;
            } elseif (is_array($item)) {
                $manifest = $this->hydrate($item);
                $manifests[$manifest->getId()] = $manifest;
            }
        }
        return $manifests;
    }

    public function dehydrate(ExtensionManifest $manifest): array
    {
        return $manifest->toArray();
    }

    public function dehydrateCollection(array $manifests): array
    {
        $dehydrated = [];
        foreach ($manifests as $id => $manifest) {
            if ($manifest instanceof ExtensionManifest) {
                $dehydrated[$manifest->getId()] = $manifest->toArray();
            } elseif (is_array($manifest)) {
                $dehydrated[$id] = $manifest;
            }
        }
        return $dehydrated;
    }

    private function hydrateResources(array $raw): ManifestResources
    {
        $config = isset($raw['config']) && is_array($raw['config']) ? $raw['config'] : null;
        if (isset($raw['config']) && is_string($raw['config'])) {
            $config = ['path' => $raw['config']];
        }

        $routes = (array)($raw['routes'] ?? []);
        $translations = (array)($raw['translations'] ?? []);
        $views = (array)($raw['views'] ?? []);
        $assets = (array)($raw['assets'] ?? []);

        return new ManifestResources($config, $routes, $translations, $views, $assets);
    }

    private function hydrateContributions(array $raw): ManifestContributions
    {
        return new ManifestContributions(
            (array)($raw['commands'] ?? []),
            (array)($raw['middlewares'] ?? []),
            (array)($raw['listeners'] ?? []),
            (array)($raw['permissions'] ?? []),
            (array)($raw['menus'] ?? []),
            (array)($raw['schedules'] ?? []),
            (array)($raw['slots'] ?? []),
            (array)($raw['healthChecks'] ?? []),
            (array)($raw['seo'] ?? []),
            (array)($raw['sitemaps'] ?? [])
        );
    }
}
