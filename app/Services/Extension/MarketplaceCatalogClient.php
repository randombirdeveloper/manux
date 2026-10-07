<?php

declare(strict_types=1);

namespace App\Services\Extension;

use App\Application\Contracts\Extension\MarketplaceCatalogClientInterface;
use App\Domain\Extension\ValueObjects\CatalogExtension;
use App\Domain\Extension\ValueObjects\CatalogVersion;
use App\Core\Path;
use Throwable;

final class MarketplaceCatalogClient implements MarketplaceCatalogClientInterface
{
    private const CACHE_TTL_SECONDS = 900;
    private const FALLBACK_CACHE_TTL_SECONDS = 86400;

    private string $cacheFile;

    public function __construct(
        private readonly string $endpointUrl = 'https://marketplace.manux.org',
        private readonly ?string $apiToken = null,
        ?string $cacheDir = null
    ) {
        $base = $cacheDir ?? Path::storage('framework/cache');
        $this->cacheFile = $base . '/marketplace_catalog_cache.json';
    }

    public function search(array $filters = []): array
    {
        $cached = $this->readCache('search_' . md5((string)json_encode($filters)));
        if ($cached !== null) {
            return $cached;
        }

        try {
            $url = rtrim($this->endpointUrl, '/') . '/v1/catalog/extensions?' . http_build_query($filters);
            $response = $this->sendRequest('GET', $url);
            if (isset($response['data'])) {
                $this->writeCache('search_' . md5((string)json_encode($filters)), $response, self::CACHE_TTL_SECONDS);
                return $response;
            }
        } catch (Throwable) {
            $fallback = $this->readFallbackCache('search_' . md5((string)json_encode($filters)));
            if ($fallback !== null) {
                $fallback['is_stale_fallback'] = true;
                return $fallback;
            }
        }

        return ['data' => [], 'pagination' => ['has_more' => false, 'next_cursor' => null, 'limit' => 20]];
    }

    public function getExtension(string $slug): ?CatalogExtension
    {
        $cached = $this->readCache('ext_' . $slug);
        if ($cached !== null) {
            return CatalogExtension::fromArray($cached);
        }

        try {
            $url = rtrim($this->endpointUrl, '/') . '/v1/catalog/extensions/' . urlencode($slug);
            $response = $this->sendRequest('GET', $url);
            if (isset($response['data'])) {
                $this->writeCache('ext_' . $slug, $response['data'], self::CACHE_TTL_SECONDS);
                return CatalogExtension::fromArray($response['data']);
            }
        } catch (Throwable) {
            $fallback = $this->readFallbackCache('ext_' . $slug);
            if ($fallback !== null) {
                return CatalogExtension::fromArray($fallback);
            }
        }

        return null;
    }

    public function getVersions(string $slug): array
    {
        try {
            $url = rtrim($this->endpointUrl, '/') . '/v1/catalog/extensions/' . urlencode($slug) . '/versions';
            $response = $this->sendRequest('GET', $url);
            return (array)($response['data'] ?? []);
        } catch (Throwable) {
            return [];
        }
    }

    public function getPackageMetadata(string $slug, string $version): ?CatalogVersion
    {
        try {
            $url = rtrim($this->endpointUrl, '/') . '/v1/packages/' . urlencode($slug) . '/' . urlencode($version);
            $response = $this->sendRequest('GET', $url);
            if (isset($response['data'])) {
                return CatalogVersion::fromArray($response['data']);
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }

    public function getAdvisories(): array
    {
        try {
            $url = rtrim($this->endpointUrl, '/') . '/v1/advisories';
            $response = $this->sendRequest('GET', $url);
            return (array)($response['data'] ?? []);
        } catch (Throwable) {
            return [];
        }
    }

    public function testConnection(): bool
    {
        try {
            $url = rtrim($this->endpointUrl, '/') . '/v1/catalog/extensions?limit=1';
            $response = $this->sendRequest('GET', $url);
            return isset($response['data']);
        } catch (Throwable) {
            return false;
        }
    }

    private function sendRequest(string $method, string $url): array
    {
        $headers = [
            'Accept: application/json',
            'User-Agent: Manux-Forum-Client/3.0.0',
            'X-Correlation-ID: ' . bin2hex(random_bytes(12)),
        ];

        if ($this->apiToken !== null && $this->apiToken !== '') {
            $headers[] = 'Authorization: Bearer ' . $this->apiToken;
        }

        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers),
                'timeout' => 5,
                'ignore_errors' => true,
            ],
        ]);

        $content = @file_get_contents($url, false, $context);
        if ($content === false) {
            throw new \RuntimeException('Failed to communicate with marketplace endpoint');
        }

        $data = json_decode($content, true);
        return is_array($data) ? $data : [];
    }

    private function readCache(string $key): ?array
    {
        if (!file_exists($this->cacheFile)) {
            return null;
        }
        $cache = json_decode((string)file_get_contents($this->cacheFile), true);
        if (!is_array($cache) || !isset($cache[$key])) {
            return null;
        }
        if (($cache[$key]['expires_at'] ?? 0) < time()) {
            return null;
        }
        return (array)($cache[$key]['data'] ?? null);
    }

    private function readFallbackCache(string $key): ?array
    {
        if (!file_exists($this->cacheFile)) {
            return null;
        }
        $cache = json_decode((string)file_get_contents($this->cacheFile), true);
        if (!is_array($cache) || !isset($cache[$key])) {
            return null;
        }
        if (($cache[$key]['fallback_expires_at'] ?? 0) < time()) {
            return null;
        }
        return (array)($cache[$key]['data'] ?? null);
    }

    private function writeCache(string $key, array $data, int $ttl): void
    {
        $dir = dirname($this->cacheFile);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $cache = file_exists($this->cacheFile) ? json_decode((string)file_get_contents($this->cacheFile), true) : [];
        if (!is_array($cache)) {
            $cache = [];
        }

        $now = time();
        $cache[$key] = [
            'data' => $data,
            'expires_at' => $now + $ttl,
            'fallback_expires_at' => $now + self::FALLBACK_CACHE_TTL_SECONDS,
        ];

        file_put_contents($this->cacheFile, (string)json_encode($cache, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
