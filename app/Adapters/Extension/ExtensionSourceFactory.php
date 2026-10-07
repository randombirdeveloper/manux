<?php

declare(strict_types=1);

namespace App\Adapters\Extension;

use App\Core\Config;
use App\Core\Path;
use Framework\Contracts\Extension\ExtensionSourceInterface;
use Framework\Engine\ManifestHydrator;
use Framework\Engine\Source\ComposerExtensionSource;
use Framework\Engine\Source\DirectoryExtensionSource;

final class ExtensionSourceFactory
{
    private string $basePath;
    private ManifestHydrator $hydrator;

    public function __construct(?string $basePath = null, ?ManifestHydrator $hydrator = null)
    {
        $this->basePath = $basePath ?? Path::base();
        $this->hydrator = $hydrator ?? new ManifestHydrator();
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
            'platform' => 'extensions/platform',
            'modules' => 'app/Modules',
            'plugins' => 'app/Plugins',
            'official' => 'extensions/official',
            'extra_plugins' => 'plugins',
            'themes' => 'themes',
            'composer' => true,
        ];

        $sources = [];
        $dirPaths = [];

        foreach ($sourcesConfig as $type => $value) {
            if ($type === 'composer' && $value === true) {
                $vendorDir = $this->basePath . '/vendor';
                if (is_dir($vendorDir)) {
                    $sources[] = new ComposerExtensionSource($vendorDir, $this->hydrator);
                }
                continue;
            }

            if (is_string($value) && $value !== '') {
                $fullPath = str_starts_with($value, '/') ? $value : $this->basePath . '/' . ltrim($value, '/');
                if (is_dir($fullPath)) {
                    $dirPaths[] = $fullPath;
                }
            } elseif (is_array($value)) {
                foreach ($value as $path) {
                    if (is_string($path) && $path !== '') {
                        $fullPath = str_starts_with($path, '/') ? $path : $this->basePath . '/' . ltrim($path, '/');
                        if (is_dir($fullPath)) {
                            $dirPaths[] = $fullPath;
                        }
                    }
                }
            }
        }

        if (!empty($dirPaths)) {
            $sources[] = new DirectoryExtensionSource($dirPaths, $this->hydrator);
        }

        return $sources;
    }
}
