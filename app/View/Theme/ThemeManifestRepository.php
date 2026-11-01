<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\Core\Path;
use App\Security\PathSanitizer;

final class ThemeManifestRepository
{
    private static array $manifestCache = [];
    private static array $configCache = [];
    private static array $directoryCache = [];

    public function __construct(
        private readonly string $themesPath,
        private readonly bool $includeInstalledThemes = false
    ) {
    }

    private function cacheKey(string $safeTheme): string
    {
        return $this->themesPath . ':' . ($this->includeInstalledThemes ? '1' : '0') . ':' . $safeTheme;
    }

    public function resolveDirectory(string $theme): ?string
    {
        $safeTheme = PathSanitizer::sanitizeFilename($theme);
        if ($safeTheme === '') {
            return null;
        }
        $key = $this->cacheKey($safeTheme);
        if (array_key_exists($key, self::$directoryCache)) {
            return self::$directoryCache[$key];
        }

        $withoutPrefix = (string)(preg_replace('/^theme_/', '', $safeTheme) ?: $safeTheme);
        $variants = array_values(array_unique([
            $safeTheme,
            str_replace('_', '-', $safeTheme),
            $withoutPrefix,
            str_replace('_', '-', $withoutPrefix),
        ]));

        foreach ($variants as $variant) {
            $candidates = [
                "{$this->themesPath}/{$variant}",
            ];
            if ($this->includeInstalledThemes) {
                $candidates[] = Path::base('extensions/themes/' . $variant);
                $candidates[] = Path::base('extensions/installed/' . $variant);
            }

            foreach ($candidates as $candidate) {
                if (is_dir($candidate)) {
                    return self::$directoryCache[$key] = $candidate;
                }
            }
        }

        return self::$directoryCache[$key] = null;
    }

    public function getManifest(string $theme): ?ThemeManifest
    {
        $safeTheme = PathSanitizer::sanitizeFilename($theme);
        $key = $this->cacheKey($safeTheme);
        if (array_key_exists($key, self::$manifestCache)) {
            return self::$manifestCache[$key];
        }

        $directory = $this->resolveDirectory($safeTheme);
        if ($directory === null) {
            return self::$manifestCache[$key] = null;
        }

        try {
            return self::$manifestCache[$key] = ThemeManifest::fromDirectory($directory);
        } catch (\Throwable) {
            return self::$manifestCache[$key] = null;
        }
    }

    public function getConfig(string $themeName): ?array
    {
        $safeTheme = PathSanitizer::sanitizeFilename($themeName);
        $key = $this->cacheKey($safeTheme);
        if (array_key_exists($key, self::$configCache)) {
            return self::$configCache[$key];
        }

        $themeDirectory = $this->resolveDirectory($safeTheme);
        $manifestFile = ($themeDirectory ?? "{$this->themesPath}/{$safeTheme}") . '/extension.json';
        if (file_exists($manifestFile)) {
            $data = json_decode((string)file_get_contents($manifestFile), true);
            if (is_array($data)) {
                $themeBlock = (array)($data['theme'] ?? []);
                return self::$configCache[$key] = array_merge($data, $themeBlock);
            }
        }

        return self::$configCache[$key] = null;
    }

    public function getAvailableThemes(string $activeTheme): array
    {
        $themes = [];
        if (!is_dir($this->themesPath)) {
            return $themes;
        }

        $dirs = glob("{$this->themesPath}/*", GLOB_ONLYDIR) ?: [];
        if ($this->includeInstalledThemes) {
            $dirs = array_merge(
                $dirs,
                glob(Path::base('extensions/themes/*'), GLOB_ONLYDIR) ?: [],
                glob(Path::base('extensions/installed/*'), GLOB_ONLYDIR) ?: []
            );
        }

        $seen = [];
        foreach ($dirs as $dir) {
            $name = basename($dir);
            if (isset($seen[$name])) {
                continue;
            }
            $manifest = $this->getManifest($name);
            if ($manifest === null) {
                continue;
            }
            $seen[$name] = true;
            $config = $this->getConfig($name) ?? ['name' => ucfirst($name), 'version' => '1.0.0'];
            $themes[] = array_merge([
                'slug' => $name,
                'is_active' => ($name === $activeTheme),
            ], $config);
        }

        usort($themes, static function (array $a, array $b): int {
            $slugA = (string)($a['slug'] ?? '');
            $slugB = (string)($b['slug'] ?? '');
            if ($slugA === ThemeManifest::BASE_SLUG && $slugB !== ThemeManifest::BASE_SLUG) {
                return -1;
            }
            if ($slugB === ThemeManifest::BASE_SLUG && $slugA !== ThemeManifest::BASE_SLUG) {
                return 1;
            }
            return strcmp($slugA, $slugB);
        });

        return $themes;
    }

    public function clearCache(): void
    {
        self::$manifestCache = [];
        self::$configCache = [];
        self::$directoryCache = [];
        ThemeAssetResolver::clearCache();
        ThemeCascadeResolver::clearCache();
    }
}
