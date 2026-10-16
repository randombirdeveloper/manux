<?php

declare(strict_types=1);

namespace App\Adapters\Extension;

use App\Core\Config;
use App\Core\Path;
use App\Services\Extension\ExtensionSecurityPolicy;
use Framework\Contracts\Extension\ExtensionSourceInterface;
use Framework\Engine\ManifestHydrator;
use Framework\Engine\Source\ComposerExtensionSource;
use Framework\Engine\Source\DirectoryExtensionSource;

final class ExtensionSourceFactory
{
    private string $basePath;
    private ManifestHydrator $hydrator;
    private ExtensionSecurityPolicy $securityPolicy;

    public function __construct(
        ?string $basePath = null,
        ?ManifestHydrator $hydrator = null,
        ?ExtensionSecurityPolicy $securityPolicy = null
    ) {
        $this->basePath = $basePath ?? Path::base();
        $this->hydrator = $hydrator ?? new ManifestHydrator();
        $this->securityPolicy = $securityPolicy ?? ExtensionSecurityPolicy::fromConfig();
    }

    public function createSources(?array $configSources = null): array
    {
        $sourcesConfig = $configSources;
        if ($sourcesConfig === null && class_exists(Config::class)) {
            $configured = Config::get('extensions.sources');
            if (is_array($configured)) {
                $sourcesConfig = $configured;
            }
        }

        $sourcesConfig ??= [
            'platform' => ['path' => 'extensions/platform', 'trusted' => true],
            'modules' => ['path' => 'app/Modules', 'trusted' => true],
            'plugins' => ['path' => 'app/Plugins', 'trusted' => true],
            'official' => ['path' => 'extensions/official', 'trusted' => true],
            'themes' => ['path' => 'themes', 'trusted' => true],
            'local' => ['path' => 'extensions/local', 'trusted' => false],
            'installed' => ['path' => 'extensions/installed', 'trusted' => false],
            'composer' => ['enabled' => true, 'trusted' => false],
        ];

        $sources = [];

        foreach ($sourcesConfig as $sourceName => $definition) {
            if ($sourceName === 'composer') {
                $enabled = $definition === true || (is_array($definition) && ($definition['enabled'] ?? false) === true);
                if (!$enabled) {
                    continue;
                }
                $vendorDir = $this->basePath . '/vendor';
                if (is_dir($vendorDir)) {
                    $trusted = is_array($definition) && ($definition['trusted'] ?? false) === true;
                    $source = new ComposerExtensionSource($vendorDir, $this->hydrator);
                    $sources[] = $trusted
                        ? $source
                        : new VerifiedExtensionSource($source, $this->securityPolicy, 'composer');
                }
                continue;
            }

            $name = is_string($sourceName) ? $sourceName : 'custom_' . $sourceName;
            $trusted = !in_array($name, ['local', 'installed', 'extra_plugins'], true);
            $paths = [];

            if (is_string($definition) && $definition !== '') {
                $paths[] = $definition;
            } elseif (is_array($definition) && isset($definition['path'])) {
                $trusted = ($definition['trusted'] ?? false) === true;
                $paths = is_array($definition['path']) ? $definition['path'] : [$definition['path']];
            } elseif (is_array($definition)) {
                $paths = $definition;
            }

            $resolvedPaths = [];
            foreach ($paths as $path) {
                if (!is_string($path) || $path === '') {
                    continue;
                }
                $fullPath = str_starts_with($path, '/') ? $path : $this->basePath . '/' . ltrim($path, '/');
                if (is_dir($fullPath)) {
                    $resolvedPaths[] = $fullPath;
                }
            }

            if ($resolvedPaths === []) {
                continue;
            }

            $source = new DirectoryExtensionSource($resolvedPaths, $this->hydrator);
            $sources[] = $trusted
                ? $source
                : new VerifiedExtensionSource($source, $this->securityPolicy, $name);
        }

        return $sources;
    }
}
