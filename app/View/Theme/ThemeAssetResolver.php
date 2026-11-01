<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\Security\PathSanitizer;

final class ThemeAssetResolver
{
    private static array $resolvedAssetCache = [];
    private static array $resolvedIntegrityCache = [];
    private static array $manifestCache = [];

    public function __construct(
        private readonly ThemeManifestRepository $repository,
        private readonly string $themesPath
    ) {
    }

    public static function clearCache(): void
    {
        self::$resolvedAssetCache = [];
        self::$resolvedIntegrityCache = [];
        self::$manifestCache = [];
    }

    public function resolveAsset(string $path, string $activeTheme, bool $isDev = false): string
    {
        $current = PathSanitizer::sanitizeFilename($activeTheme);
        $safePath = PathSanitizer::sanitizePath($path);

        if ($isDev) {
            return "http://localhost:5173/themes/{$current}/{$safePath}";
        }

        $cacheKey = "{$this->themesPath}:{$current}:{$safePath}";
        if (isset(self::$resolvedAssetCache[$cacheKey])) {
            return self::$resolvedAssetCache[$cacheKey];
        }

        $themeChain = [$current];
        $parent = $this->repository->getManifest($current)?->parent;
        if ($parent !== null && !in_array($parent, $themeChain, true)) {
            $themeChain[] = $parent;
        }
        if (!in_array(ThemeManifest::BASE_SLUG, $themeChain, true)) {
            $themeChain[] = ThemeManifest::BASE_SLUG;
        }

        foreach ($themeChain as $theme) {
            $themeDirectory = $this->repository->resolveDirectory($theme);
            if ($themeDirectory === null) {
                continue;
            }
            $manifest = $this->loadManifest("{$themeDirectory}/manifest.json");
            if ($manifest !== null) {
                $entry = $this->findManifestEntry($manifest, $safePath);
                if (is_array($entry) && isset($entry['file']) && is_string($entry['file'])) {
                    return self::$resolvedAssetCache[$cacheKey] = '/build/' . $entry['file'];
                }
                if (is_string($entry)) {
                    return self::$resolvedAssetCache[$cacheKey] = "/themes/{$theme}/" . $entry;
                }
            }
            if ($theme === ThemeManifest::BASE_SLUG) {
                $publicRel = str_starts_with($safePath, 'assets/') ? $safePath : 'assets/' . $safePath;
                if (is_file(\App\Core\Path::public($publicRel))) {
                    return self::$resolvedAssetCache[$cacheKey] = '/' . $publicRel;
                }
            }
            if (is_file($themeDirectory . '/' . $safePath)) {
                return self::$resolvedAssetCache[$cacheKey] = "/themes/{$theme}/{$safePath}";
            }
            if (!str_starts_with($safePath, 'assets/') && is_file($themeDirectory . '/assets/' . $safePath)) {
                return self::$resolvedAssetCache[$cacheKey] = "/themes/{$theme}/assets/{$safePath}";
            }
        }

        return self::$resolvedAssetCache[$cacheKey] = '/themes/' . ThemeManifest::BASE_SLUG . "/{$safePath}";
    }

    public function resolveIntegrity(string $path, string $activeTheme): string
    {
        $current = PathSanitizer::sanitizeFilename($activeTheme);
        $safePath = PathSanitizer::sanitizePath($path);
        $cacheKey = "{$this->themesPath}:{$current}:{$safePath}";
        if (isset(self::$resolvedIntegrityCache[$cacheKey])) {
            return self::$resolvedIntegrityCache[$cacheKey];
        }

        $themeDirectory = $this->repository->resolveDirectory($current) ?? "{$this->themesPath}/{$current}";
        $manifest = $this->loadManifest("{$themeDirectory}/manifest.json");
        if ($manifest !== null) {
            $entry = $this->findManifestEntry($manifest, $safePath);
            if (is_array($entry) && isset($entry['integrity'])) {
                return self::$resolvedIntegrityCache[$cacheKey] = (string)$entry['integrity'];
            }
        }

        return self::$resolvedIntegrityCache[$cacheKey] = '';
    }

    private function loadManifest(string $manifestFile): ?array
    {
        if (array_key_exists($manifestFile, self::$manifestCache)) {
            return self::$manifestCache[$manifestFile];
        }
        if (!file_exists($manifestFile)) {
            return self::$manifestCache[$manifestFile] = null;
        }
        $manifest = json_decode((string)file_get_contents($manifestFile), true);
        return self::$manifestCache[$manifestFile] = is_array($manifest) ? $manifest : null;
    }

    private function findManifestEntry(array $manifest, string $safePath): array|string|null
    {
        if (isset($manifest[$safePath])) {
            return $manifest[$safePath];
        }

        $suffix = '/Resources/' . ltrim($safePath, '/');
        foreach ($manifest as $key => $entry) {
            if (is_string($key) && str_ends_with($key, $suffix) && (is_array($entry) || is_string($entry))) {
                return $entry;
            }
        }

        return null;
    }
}
