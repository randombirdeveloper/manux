<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

final readonly class CompiledRuntimeSnapshot implements ExtensionRuntimeInterface
{
    public function __construct(
        private int $revision,
        private array $activeExtensionIds,
        private array $manifests,
        private ContributionCatalog $contributionCatalog,
        private array $routes = [],
        private array $middlewarePipeline = [],
        private array $views = [],
        private array $translations = [],
        private array $assets = [],
        private array $commands = [],
        private array $listeners = [],
        private array $seo = [],
        private array $sitemaps = [],
        private array $allowedJobs = [],
        private string $fingerprint = '',
        private int $timestamp = 0,
        private ?ExtensionScope $scope = null,
        private string $buildId = 'v4-compiled',
        private string $schemaVersion = '4.0',
        private array $activeCapabilities = [],
        private array $services = [],
        private array $themes = []
    ) {
    }

    public function getRevision(): int
    {
        return $this->revision;
    }

    public function getActiveExtensionIds(): array
    {
        return $this->activeExtensionIds;
    }

    public function getActiveIds(): array
    {
        return $this->activeExtensionIds;
    }

    public function getManifests(): array
    {
        return $this->manifests;
    }

    public function getSortedManifests(): array
    {
        return $this->manifests;
    }

    public function getManifest(string $id): ?ExtensionManifest
    {
        if (isset($this->manifests[$id])) {
            $m = $this->manifests[$id];
            if ($m instanceof ExtensionManifest) {
                return $m;
            }
        }
        foreach ($this->manifests as $manifest) {
            if ($manifest instanceof ExtensionManifest && $manifest->getId() === $id) {
                return $manifest;
            }
        }
        return null;
    }

    public function getActiveManifests(): array
    {
        $active = [];
        foreach ($this->activeExtensionIds as $id) {
            $manifest = $this->getManifest($id);
            if ($manifest !== null) {
                $active[$id] = $manifest;
            }
        }
        return $active;
    }

    public function getSelectedTheme(): ?string
    {
        if (isset($this->themes['active']) && is_string($this->themes['active'])) {
            return $this->themes['active'];
        }
        if (isset($this->themes['selected']) && is_string($this->themes['selected'])) {
            return $this->themes['selected'];
        }
        return 'theme_default';
    }

    public function getContributionCatalog(): ContributionCatalog
    {
        return $this->contributionCatalog;
    }

    public function getRoutes(): array
    {
        return $this->routes;
    }

    public function getMiddlewarePipeline(): array
    {
        return $this->middlewarePipeline;
    }

    public function getViews(): array
    {
        return $this->views;
    }

    public function getTranslations(): array
    {
        return $this->translations;
    }

    public function getAssets(): array
    {
        return $this->assets;
    }

    public function getCommands(): array
    {
        return $this->commands;
    }

    public function getListeners(): array
    {
        return $this->listeners;
    }

    public function getSeo(): array
    {
        return $this->seo;
    }

    public function getSitemaps(): array
    {
        return $this->sitemaps;
    }

    public function getAllowedJobs(): array
    {
        return $this->allowedJobs;
    }

    public function getServices(): array
    {
        return $this->services;
    }

    public function getThemes(): array
    {
        return $this->themes;
    }

    public function getFingerprint(): string
    {
        return $this->fingerprint;
    }

    public function getBuildId(): string
    {
        return $this->buildId;
    }

    public function getSchemaVersion(): string
    {
        return $this->schemaVersion;
    }

    public function getTimestamp(): int
    {
        return $this->timestamp;
    }

    public function getScope(): ExtensionScope
    {
        return $this->scope ?? ExtensionScope::global();
    }

    public function isExtensionActive(string $extensionId): bool
    {
        return in_array($extensionId, $this->activeExtensionIds, true);
    }

    public function isActive(string $extensionId): bool
    {
        return $this->isExtensionActive($extensionId);
    }

    public function hasCapability(string $capability): bool
    {
        if (in_array($capability, $this->activeCapabilities, true)) {
            return true;
        }
        foreach ($this->activeExtensionIds as $extId) {
            $manifest = $this->getManifest($extId);
            if ($manifest instanceof ExtensionManifest && $manifest->hasCapability($capability)) {
                return true;
            }
        }
        return false;
    }

    public function getActiveCapabilities(): array
    {
        if (!empty($this->activeCapabilities)) {
            return $this->activeCapabilities;
        }
        $capabilities = [];
        foreach ($this->activeExtensionIds as $extId) {
            $manifest = $this->getManifest($extId);
            if ($manifest instanceof ExtensionManifest) {
                foreach ($manifest->getCapabilities() as $cap) {
                    $capabilities[] = $cap;
                }
            }
        }
        return array_values(array_unique($capabilities));
    }

    public function toArray(): array
    {
        $manifestScalars = [];
        foreach ($this->manifests as $id => $m) {
            if ($m instanceof ExtensionManifest) {
                $manifestScalars[$m->getId()] = $m->toArray();
            } elseif (is_array($m)) {
                $manifestScalars[$m['id'] ?? (string)$id] = $m;
            }
        }

        return [
            'schemaVersion' => $this->schemaVersion,
            'buildId' => $this->buildId,
            'scope' => $this->getScope()->getKey(),
            'revision' => $this->revision,
            'activeIds' => $this->activeExtensionIds,
            'activeExtensionIds' => $this->activeExtensionIds,
            'activeCapabilities' => $this->getActiveCapabilities(),
            'manifests' => $manifestScalars,
            'timestamp' => $this->timestamp,
            'fingerprint' => $this->fingerprint,
            'routes' => $this->normalizeList($this->routes),
            'middlewarePipeline' => $this->normalizeList($this->middlewarePipeline),
            'views' => $this->normalizeList($this->views),
            'translations' => $this->normalizeList($this->translations),
            'assets' => $this->normalizeList($this->assets),
            'commands' => $this->normalizeList($this->commands),
            'listeners' => $this->normalizeList($this->listeners),
            'seo' => $this->normalizeList($this->seo),
            'sitemaps' => $this->normalizeList($this->sitemaps),
            'allowedJobs' => $this->allowedJobs,
            'services' => $this->services,
            'themes' => $this->themes,
        ];
    }

    private function normalizeList(array $items): array
    {
        $normalized = [];
        foreach ($items as $k => $item) {
            if (is_object($item) && method_exists($item, 'toArray')) {
                $normalized[$k] = $item->toArray();
            } elseif (is_array($item)) {
                $normalized[$k] = $this->normalizeList($item);
            } else {
                $normalized[$k] = $item;
            }
        }
        return $normalized;
    }
}
