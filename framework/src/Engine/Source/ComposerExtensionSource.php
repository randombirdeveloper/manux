<?php

declare(strict_types=1);

namespace Framework\Engine\Source;

use Framework\Contracts\Extension\ExtensionSourceInterface;
use Framework\Engine\ManifestHydrator;
use Framework\Engine\ManifestValidator;

final class ComposerExtensionSource implements ExtensionSourceInterface
{
    private string $vendorDir;
    private ManifestHydrator $hydrator;

    public function __construct(string $vendorDir, ?ManifestHydrator $hydrator = null)
    {
        $this->vendorDir = $vendorDir;
        $this->hydrator = $hydrator ?? new ManifestHydrator();
    }

    private static array $memoryCache = [];

    public function discover(): iterable
    {
        $installedFile = $this->vendorDir . '/composer/installed.json';
        $mtime = @filemtime($installedFile);
        if ($mtime === false) {
            return [];
        }

        $cacheKey = $installedFile . ':' . $mtime . ':' . (int)@filesize($installedFile);
        if (isset(self::$memoryCache[$cacheKey])) {
            return self::$memoryCache[$cacheKey];
        }

        $diskCacheFile = dirname(__DIR__, 4) . '/storage/framework/cache/composer-extensions.cache.php';
        if (is_file($diskCacheFile)) {
            $diskCache = @include $diskCacheFile;
            if (is_array($diskCache) && ($diskCache['key'] ?? '') === $cacheKey && is_array($diskCache['entries'] ?? null)) {
                $manifests = [];
                foreach ($diskCache['entries'] as $entry) {
                    if (is_array($entry) && isset($entry['data'], $entry['dir']) && is_array($entry['data'])) {
                        $manifests[] = $this->hydrator->hydrate($entry['data'], (string)$entry['dir']);
                    }
                }
                return self::$memoryCache[$cacheKey] = $manifests;
            }
        }

        $raw = file_get_contents($installedFile);
        if ($raw === false) {
            return [];
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return [];
        }

        $packages = $data['packages'] ?? $data;
        if (!is_array($packages)) {
            return [];
        }

        $manifests = [];
        $entries = [];
        foreach ($packages as $pkg) {
            if (!is_array($pkg)) {
                continue;
            }

            $installPath = (string)($pkg['install-path'] ?? '');
            $packageDir = $installPath !== ''
                ? $this->vendorDir . '/composer/' . $installPath
                : $this->vendorDir . '/' . ($pkg['name'] ?? '');

            $manifestFile = $packageDir . '/extension.json';
            if (file_exists($manifestFile)) {
                $manifestRaw = file_get_contents($manifestFile);
                if ($manifestRaw !== false) {
                    $manifestData = json_decode($manifestRaw, true);
                    if (is_array($manifestData)) {
                        ManifestValidator::validateRawManifest($manifestData);
                        $entries[] = ['data' => $manifestData, 'dir' => $packageDir];
                        $manifests[] = $this->hydrator->hydrate($manifestData, $packageDir);
                    }
                }
            }
        }

        $dir = dirname($diskCacheFile);
        if (is_dir($dir) || @mkdir($dir, 0777, true)) {
            $code = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export(['key' => $cacheKey, 'entries' => $entries], true) . ";\n";
            @file_put_contents($diskCacheFile, $code, LOCK_EX);
        }

        return self::$memoryCache[$cacheKey] = $manifests;
    }

    public function getFingerprint(): string
    {
        $installedFile = $this->vendorDir . '/composer/installed.json';
        if (!file_exists($installedFile)) {
            return 'composer-none';
        }
        return hash('xxh128', (string)filemtime($installedFile));
    }
}
