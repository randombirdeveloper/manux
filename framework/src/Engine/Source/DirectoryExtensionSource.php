<?php

declare(strict_types=1);

namespace Framework\Engine\Source;

use Framework\Contracts\Extension\ExtensionSourceInterface;
use Framework\Engine\ManifestHydrator;
use Framework\Engine\ManifestValidator;

final class DirectoryExtensionSource implements ExtensionSourceInterface
{
    private const MANIFEST_FILE = 'extension.json';

    private array $directories;
    private ManifestHydrator $hydrator;

    public function __construct(array|string $directories, ?ManifestHydrator $hydrator = null)
    {
        $this->directories = is_array($directories) ? $directories : [$directories];
        $this->hydrator = $hydrator ?? new ManifestHydrator();
    }

    private static array $manifestCache = [];

    public function discover(): iterable
    {
        $manifests = [];
        foreach ($this->directories as $baseDir) {
            if (!is_dir($baseDir)) {
                continue;
            }

            $items = scandir($baseDir);
            if ($items === false) {
                continue;
            }

            foreach ($items as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }

                $packageDir = $baseDir . DIRECTORY_SEPARATOR . $item;
                if (!is_dir($packageDir)) {
                    continue;
                }

                $manifestPath = $packageDir . DIRECTORY_SEPARATOR . self::MANIFEST_FILE;
                if (!file_exists($manifestPath)) {
                    continue;
                }

                $cacheKey = $manifestPath . ':' . (int)@filemtime($manifestPath) . ':' . (int)@filesize($manifestPath);
                if (isset(self::$manifestCache[$cacheKey])) {
                    $manifests[] = self::$manifestCache[$cacheKey];
                    continue;
                }

                $raw = file_get_contents($manifestPath);
                if ($raw === false) {
                    continue;
                }

                $data = json_decode($raw, true);
                if (!is_array($data)) {
                    continue;
                }

                ManifestValidator::validateRawManifest($data);
                $hydrated = $this->hydrator->hydrate($data, $packageDir);
                self::$manifestCache[$cacheKey] = $hydrated;
                $manifests[] = $hydrated;
            }
        }

        return $manifests;
    }

    public function getFingerprint(): string
    {
        $hashes = [];
        foreach ($this->directories as $dir) {
            if (!is_dir($dir)) {
                continue;
            }
            $hashes[] = $dir . ':' . filemtime($dir);
            $items = scandir($dir);
            if ($items === false) {
                continue;
            }
            foreach ($items as $item) {
                if ($item === '.' || $item === '..') {
                    continue;
                }
                $pkg = $dir . DIRECTORY_SEPARATOR . $item;
                $manifest = $pkg . DIRECTORY_SEPARATOR . self::MANIFEST_FILE;
                if (file_exists($manifest)) {
                    $hashes[] = $item . ':' . filemtime($manifest) . ':' . filesize($manifest);
                }
            }
        }
        return hash('xxh128', implode('|', $hashes));
    }
}
