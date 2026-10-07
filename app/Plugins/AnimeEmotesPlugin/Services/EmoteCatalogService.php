<?php

declare(strict_types=1);

namespace App\Plugins\AnimeEmotesPlugin\Services;

use App\Core\Path;
use App\Plugins\AnimeEmotesPlugin\Domain\AnimeEmote;
use App\Plugins\AnimeEmotesPlugin\Domain\AnimeEmoteRepositoryInterface;

final class EmoteCatalogService
{
    private AnimeEmoteRepositoryInterface $repository;
    private string $cacheDir;
    private array $memoryCache = [];

    public function __construct(AnimeEmoteRepositoryInterface $repository, ?string $cacheDir = null)
    {
        $this->repository = $repository;
        $this->cacheDir = $cacheDir ?? Path::storage('framework/cache');
        if (!is_dir($this->cacheDir)) {
            @mkdir($this->cacheDir, 0775, true);
        }
    }

    public function getActiveCatalog(string $tenantId = 'default'): array
    {
        if (isset($this->memoryCache[$tenantId])) {
            return $this->memoryCache[$tenantId];
        }

        $cacheFile = $this->getCacheFilePath($tenantId);
        if (file_exists($cacheFile)) {
            $data = json_decode((string)file_get_contents($cacheFile), true);
            if (is_array($data)) {
                $this->memoryCache[$tenantId] = $data;
                return $data;
            }
        }

        return $this->rebuildCache($tenantId);
    }

    public function rebuildCache(string $tenantId = 'default'): array
    {
        $emotes = $this->repository->findActiveByTenant($tenantId);
        $categories = $this->repository->findAllCategories($tenantId);

        $catMap = [];
        foreach ($categories as $cat) {
            $catMap[$cat->id] = [
                'id' => $cat->id,
                'name' => $cat->name,
                'slug' => $cat->slug,
                'icon' => $cat->icon,
            ];
        }

        $catalog = [];
        $codeMap = [];
        foreach ($emotes as $emote) {
            $item = $emote->toArray();
            $item['category_name'] = isset($catMap[$emote->categoryId]) ? $catMap[$emote->categoryId]['name'] : '';
            $catalog[] = $item;
            $codeMap[$emote->code] = $item;
        }

        $payload = [
            'catalog' => $catalog,
            'code_map' => $codeMap,
            'categories' => array_values($catMap),
            'generated_at' => date('Y-m-d H:i:s'),
        ];

        $this->memoryCache[$tenantId] = $payload;

        $cacheFile = $this->getCacheFilePath($tenantId);
        @file_put_contents($cacheFile, json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return $payload;
    }

    public function invalidateCache(string $tenantId = 'default'): void
    {
        unset($this->memoryCache[$tenantId]);
        $cacheFile = $this->getCacheFilePath($tenantId);
        if (file_exists($cacheFile)) {
            @unlink($cacheFile);
        }
    }

    public function buildRegexPattern(string $tenantId = 'default'): ?string
    {
        $catalogData = $this->getActiveCatalog($tenantId);
        $codeMap = $catalogData['code_map'] ?? [];

        if (empty($codeMap)) {
            return null;
        }

        $escapedCodes = [];
        foreach (array_keys($codeMap) as $code) {
            $stripped = trim((string)$code, ':');
            if ($stripped !== '') {
                $escapedCodes[] = preg_quote($stripped, '/');
            }
        }

        if (empty($escapedCodes)) {
            return null;
        }

        usort($escapedCodes, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        return '/(?<!\w):(' . implode('|', $escapedCodes) . '):(?!\w)/i';
    }

    public function findByCode(string $tenantId, string $code): ?array
    {
        $catalogData = $this->getActiveCatalog($tenantId);
        $codeMap = $catalogData['code_map'] ?? [];

        return $codeMap[$code] ?? null;
    }

    public function search(string $tenantId, string $query): array
    {
        $query = mb_strtolower(trim($query), 'UTF-8');
        if ($query === '') {
            return $this->getActiveCatalog($tenantId)['catalog'] ?? [];
        }

        $catalog = $this->getActiveCatalog($tenantId)['catalog'] ?? [];
        $results = [];

        foreach ($catalog as $emote) {
            $code = mb_strtolower((string)$emote['code'], 'UTF-8');
            $name = mb_strtolower((string)$emote['name'], 'UTF-8');
            if (str_contains($code, $query) || str_contains($name, $query)) {
                $results[] = $emote;
            }
        }

        return $results;
    }

    private function getCacheFilePath(string $tenantId): string
    {
        $safeTenant = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $tenantId);
        return $this->cacheDir . '/anime_emotes_' . $safeTenant . '.json';
    }
}
