<?php

declare(strict_types=1);

namespace Framework\Adapter\Cache;

use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionType;

final class ExtensionCacheManager
{
    private string $cachePath;

    public function __construct(string $cachePath)
    {
        $this->cachePath = $cachePath;
    }

    public function isCached(string $fingerprint): bool
    {
        if (!file_exists($this->cachePath)) {
            return false;
        }

        $data = include $this->cachePath;
        return is_array($data) && isset($data['fingerprint']) && $data['fingerprint'] === $fingerprint;
    }

    public function loadCached(): array
    {
        if (!file_exists($this->cachePath)) {
            return [];
        }

        $data = include $this->cachePath;
        if (!is_array($data) || !isset($data['manifests']) || !is_array($data['manifests'])) {
            return [];
        }

        $manifests = [];
        foreach ($data['manifests'] as $item) {
            if (!is_array($item)) {
                continue;
            }
            $manifests[] = new ExtensionManifest(
                (string)($item['id'] ?? ''),
                ExtensionType::tryFrom((string)($item['type'] ?? 'module')) ?? ExtensionType::MODULE,
                (string)($item['version'] ?? '1.0.0'),
                (string)($item['contractVersion'] ?? '1.0'),
                (string)($item['provider'] ?? ''),
                (array)($item['dependencies'] ?? []),
                (array)($item['autoload'] ?? []),
                (array)($item['resources'] ?? []),
                (string)($item['basePath'] ?? '')
            );
        }

        return $manifests;
    }

    public function writeCache(array $manifests, string $fingerprint): void
    {
        $dir = dirname($this->cachePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $serialized = [];
        foreach ($manifests as $manifest) {
            if ($manifest instanceof ExtensionManifest) {
                $serialized[] = $manifest->toArray();
            }
        }

        $content = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export([
            'fingerprint' => $fingerprint,
            'manifests' => $serialized,
        ], true) . ";\n";

        file_put_contents($this->cachePath, $content, LOCK_EX);
    }

    public function clear(): bool
    {
        if (file_exists($this->cachePath)) {
            return unlink($this->cachePath);
        }
        return false;
    }
}
