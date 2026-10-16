<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\Extension\ExtensionRuntimeSnapshot;
use Framework\Contracts\Extension\ExtensionScope;

final class SnapshotCacheService
{
    private string $cachePath;
    private ManifestHydrator $hydrator;

    public function __construct(?string $cachePath = null, ?ManifestHydrator $hydrator = null)
    {
        $this->cachePath = $cachePath ?? dirname(__DIR__, 3) . '/storage/framework/cache/extension-runtime-snapshot.php';
        $this->hydrator = $hydrator ?? new ManifestHydrator();
    }

    public function getCachePath(): string
    {
        return $this->cachePath;
    }

    public function hasValidCache(
        int $expectedRevision,
        string $catalogFingerprint = '',
        string $scopeKey = 'global',
        string $appRelease = ''
    ): bool {
        if (!is_file($this->cachePath)) {
            return false;
        }

        $data = $this->loadCacheData();
        if ($data === null) {
            return false;
        }

        if (($data['revision'] ?? -1) !== $expectedRevision) {
            return false;
        }

        if ($scopeKey !== '' && ($data['scope'] ?? 'global') !== $scopeKey) {
            return false;
        }

        if ($catalogFingerprint !== '' && ($data['catalogFingerprint'] ?? '') !== $catalogFingerprint) {
            return false;
        }

        if ($appRelease !== '' && ($data['appRelease'] ?? '') !== $appRelease) {
            return false;
        }

        return true;
    }

    public function getCachedSnapshot(): ?ExtensionRuntimeSnapshot
    {
        $data = $this->loadCacheData();
        if ($data === null) {
            return null;
        }

        $rawManifests = (array)($data['manifests'] ?? []);
        $hydratedManifests = $this->hydrator->hydrateCollection($rawManifests);
        $scopeKey = (string)($data['scope'] ?? 'global');

        return new ExtensionRuntimeSnapshot(
            (int)($data['revision'] ?? 1),
            (array)($data['activeIds'] ?? []),
            $hydratedManifests,
            (int)($data['timestamp'] ?? time()),
            (string)($data['fingerprint'] ?? ''),
            new ExtensionScope($scopeKey)
        );
    }

    public function saveSnapshot(
        ExtensionRuntimeSnapshot $snapshot,
        string $catalogFingerprint = '',
        string $appRelease = ''
    ): bool {
        try {
            $dir = dirname($this->cachePath);
            if (!is_dir($dir) && !@mkdir($dir, 0777, true) && !is_dir($dir)) {
                return false;
            }

            $payload = [
                'scope' => $snapshot->getScope()->getKey(),
                'revision' => $snapshot->getRevision(),
                'activeIds' => $snapshot->getActiveIds(),
                'manifests' => $this->hydrator->dehydrateCollection($snapshot->getManifests()),
                'timestamp' => $snapshot->getTimestamp(),
                'fingerprint' => $snapshot->getFingerprint(),
                'catalogFingerprint' => $catalogFingerprint,
                'appRelease' => $appRelease,
                'schemaVersion' => '2.0',
            ];

            $code = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($payload, true) . ";\n";
            $tmp = $this->cachePath . '.' . bin2hex(random_bytes(6)) . '.tmp';

            if (@file_put_contents($tmp, $code, LOCK_EX) === false) {
                return false;
            }

            @chmod($tmp, 0666);
            $renamed = @rename($tmp, $this->cachePath);
            if ($renamed) {
                @chmod($this->cachePath, 0666);
                $this->cachedData = $payload;
                return true;
            }

            if (file_exists($tmp)) {
                @unlink($tmp);
            }
            return false;
        } catch (\Throwable) {
            if (isset($tmp) && file_exists($tmp)) {
                @unlink($tmp);
            }
            return false;
        }
    }

    private ?array $cachedData = null;

    public function clearCache(): bool
    {
        $this->cachedData = null;
        if (is_file($this->cachePath)) {
            return @unlink($this->cachePath);
        }
        return true;
    }

    private function loadCacheData(): ?array
    {
        if (!is_file($this->cachePath)) {
            $this->cachedData = null;
            return null;
        }

        if ($this->cachedData !== null) {
            return $this->cachedData;
        }

        try {
            $data = (static function (string $file): mixed {
                return require $file;
            })($this->cachePath);

            $this->cachedData = is_array($data) ? $data : null;
            return $this->cachedData;
        } catch (\Throwable) {
            return null;
        }
    }
}
