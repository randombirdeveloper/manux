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
    private static array $discoveredBySignature = [];
    private static array $fingerprintBySignature = [];
    private static ?array $rawDiskCache = null;

    public function discover(): iterable
    {
        $signature = $this->buildDirectoriesSignature();
        if ($signature !== '' && isset(self::$discoveredBySignature[$signature])) {
            return self::$discoveredBySignature[$signature];
        }

        self::loadDiskCache();
        if ($signature !== '' && isset(self::$rawDiskCache['__sig_entries:' . $signature]) && is_array(self::$rawDiskCache['__sig_entries:' . $signature])) {
            $manifests = [];
            foreach (self::$rawDiskCache['__sig_entries:' . $signature] as $entry) {
                if (is_array($entry) && isset($entry['dir'], $entry['data']) && is_string($entry['dir']) && is_array($entry['data'])) {
                    $manifests[] = $this->hydrator->hydrate($entry['data'], $entry['dir']);
                }
            }
            return self::$discoveredBySignature[$signature] = $manifests;
        }

        $dirty = false;
        $manifests = [];
        $sigEntries = [];
        foreach ($this->directories as $baseDir) {
            if (!is_dir($baseDir)) {
                continue;
            }

            $dirMtime = (int)@filemtime($baseDir);
            $dirCacheKey = '__dir_items:' . $baseDir;
            $cachedDirEntry = self::$rawDiskCache[$dirCacheKey] ?? null;
            if (
                $dirMtime > 0
                && is_array($cachedDirEntry)
                && ($cachedDirEntry['mtime'] ?? 0) === $dirMtime
                && is_array($cachedDirEntry['items'] ?? null)
            ) {
                $items = $cachedDirEntry['items'];
            } else {
                $scanned = scandir($baseDir);
                if ($scanned === false) {
                    continue;
                }
                $items = [];
                foreach ($scanned as $candidate) {
                    if ($candidate === '.' || $candidate === '..') {
                        continue;
                    }
                    $candidateManifest = $baseDir . DIRECTORY_SEPARATOR . $candidate . DIRECTORY_SEPARATOR . self::MANIFEST_FILE;
                    if (is_file($candidateManifest)) {
                        $items[] = $candidate;
                    }
                }
                if ($dirMtime > 0) {
                    self::$rawDiskCache[$dirCacheKey] = [
                        'mtime' => $dirMtime,
                        'items' => $items,
                    ];
                    $dirty = true;
                }
            }

            foreach ($items as $item) {
                if (!is_string($item) || $item === '' || $item === '.' || $item === '..') {
                    continue;
                }

                $packageDir = $baseDir . DIRECTORY_SEPARATOR . $item;
                $manifestPath = $packageDir . DIRECTORY_SEPARATOR . self::MANIFEST_FILE;
                $mtime = @filemtime($manifestPath);
                if ($mtime === false) {
                    continue;
                }

                $size = (int)@filesize($manifestPath);
                $cacheKey = $manifestPath . ':' . $mtime . ':' . $size;
                if (isset(self::$manifestCache[$cacheKey]) && isset(self::$rawDiskCache[$cacheKey]) && is_array(self::$rawDiskCache[$cacheKey])) {
                    $manifests[] = self::$manifestCache[$cacheKey];
                    $sigEntries[] = ['dir' => $packageDir, 'data' => self::$rawDiskCache[$cacheKey]];
                    continue;
                }

                if (isset(self::$rawDiskCache[$cacheKey]) && is_array(self::$rawDiskCache[$cacheKey])) {
                    $hydrated = $this->hydrator->hydrate(self::$rawDiskCache[$cacheKey], $packageDir);
                    self::$manifestCache[$cacheKey] = $hydrated;
                    $manifests[] = $hydrated;
                    $sigEntries[] = ['dir' => $packageDir, 'data' => self::$rawDiskCache[$cacheKey]];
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
                self::$rawDiskCache[$cacheKey] = $data;
                $dirty = true;
                $hydrated = $this->hydrator->hydrate($data, $packageDir);
                self::$manifestCache[$cacheKey] = $hydrated;
                $manifests[] = $hydrated;
                $sigEntries[] = ['dir' => $packageDir, 'data' => $data];
            }
        }

        if ($signature !== '') {
            self::$rawDiskCache['__sig_entries:' . $signature] = $sigEntries;
            $dirty = true;
        }

        if ($dirty) {
            self::saveDiskCache();
        }

        if ($signature !== '') {
            self::$discoveredBySignature[$signature] = $manifests;
        }

        return $manifests;
    }

    private function buildDirectoriesSignature(): string
    {
        $parts = [];
        foreach ($this->directories as $dir) {
            if (!is_dir($dir)) {
                continue;
            }
            $parts[] = $dir . ':' . (int)@filemtime($dir);
        }
        return implode('|', $parts);
    }

    private static function getDiskCachePath(): string
    {
        return dirname(__DIR__, 4) . '/storage/framework/cache/extension-manifests.cache.php';
    }

    private static function loadDiskCache(): void
    {
        if (self::$rawDiskCache !== null) {
            return;
        }
        $file = self::getDiskCachePath();
        if (is_file($file)) {
            $loaded = @include $file;
            if (is_array($loaded)) {
                self::$rawDiskCache = $loaded;
                return;
            }
        }
        self::$rawDiskCache = [];
    }

    private static function saveDiskCache(): void
    {
        if (self::$rawDiskCache === null) {
            return;
        }
        $file = self::getDiskCachePath();
        $dir = dirname($file);
        if (!is_dir($dir) && !@mkdir($dir, 0777, true) && !is_dir($dir)) {
            return;
        }
        $code = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export(self::$rawDiskCache, true) . ";\n";
        $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($tmp, $code, LOCK_EX) !== false) {
            @chmod($tmp, 0666);
            if (!@rename($tmp, $file) && file_exists($tmp)) {
                @unlink($tmp);
            }
        }
    }

    public function getFingerprint(): string
    {
        $signature = $this->buildDirectoriesSignature();
        if ($signature !== '' && isset(self::$fingerprintBySignature[$signature])) {
            return self::$fingerprintBySignature[$signature];
        }

        self::loadDiskCache();
        if ($signature !== '' && isset(self::$rawDiskCache['__sig_fp:' . $signature]) && is_string(self::$rawDiskCache['__sig_fp:' . $signature])) {
            return self::$fingerprintBySignature[$signature] = self::$rawDiskCache['__sig_fp:' . $signature];
        }

        $hashes = [];
        foreach ($this->directories as $dir) {
            if (!is_dir($dir)) {
                continue;
            }
            $dirMtime = (int)@filemtime($dir);
            $hashes[] = $dir . ':' . $dirMtime;
            $dirCacheKey = '__dir_items:' . $dir;
            $cachedDirEntry = self::$rawDiskCache[$dirCacheKey] ?? null;
            $items = (
                $dirMtime > 0
                && is_array($cachedDirEntry)
                && ($cachedDirEntry['mtime'] ?? 0) === $dirMtime
                && is_array($cachedDirEntry['items'] ?? null)
            ) ? $cachedDirEntry['items'] : (scandir($dir) ?: []);

            foreach ($items as $item) {
                if (!is_string($item) || $item === '.' || $item === '..') {
                    continue;
                }
                $pkg = $dir . DIRECTORY_SEPARATOR . $item;
                $manifest = $pkg . DIRECTORY_SEPARATOR . self::MANIFEST_FILE;
                $mtime = @filemtime($manifest);
                if ($mtime !== false) {
                    $hashes[] = $item . ':' . $mtime . ':' . (int)@filesize($manifest);
                }
            }
        }
        $fingerprint = hash('xxh128', implode('|', $hashes));
        if ($signature !== '') {
            self::$fingerprintBySignature[$signature] = $fingerprint;
            self::$rawDiskCache['__sig_fp:' . $signature] = $fingerprint;
            self::saveDiskCache();
        }
        return $fingerprint;
    }
}
