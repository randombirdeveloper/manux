<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\Security\PathSanitizer;

final class ThemeAssetResolver
{
    public function __construct(
        private readonly ThemeManifestRepository $repository,
        private readonly string $themesPath
    ) {
    }

    public function resolveAsset(string $path, string $activeTheme, bool $isDev = false): string
    {
        $current = PathSanitizer::sanitizeFilename($activeTheme);
        $safePath = PathSanitizer::sanitizePath($path);

        if ($isDev) {
            return "http://localhost:5173/themes/{$current}/{$safePath}";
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
            $manifestFile = "{$themeDirectory}/manifest.json";
            if (file_exists($manifestFile)) {
                $manifest = json_decode((string)file_get_contents($manifestFile), true);
                if (isset($manifest[$safePath]['file'])) {
                    return '/build/' . $manifest[$safePath]['file'];
                }
                if (isset($manifest[$safePath]) && is_string($manifest[$safePath])) {
                    return "/themes/{$theme}/" . $manifest[$safePath];
                }
            }
            if (is_file($themeDirectory . '/' . $safePath)) {
                return "/themes/{$theme}/{$safePath}";
            }
            if (!str_starts_with($safePath, 'assets/') && is_file($themeDirectory . '/assets/' . $safePath)) {
                return "/themes/{$theme}/assets/{$safePath}";
            }
        }

        return '/themes/' . ThemeManifest::BASE_SLUG . "/{$safePath}";
    }

    public function resolveIntegrity(string $path, string $activeTheme): string
    {
        $current = PathSanitizer::sanitizeFilename($activeTheme);
        $safePath = PathSanitizer::sanitizePath($path);

        $themeDirectory = $this->repository->resolveDirectory($current) ?? "{$this->themesPath}/{$current}";
        $manifestFile = "{$themeDirectory}/manifest.json";
        if (file_exists($manifestFile)) {
            $manifest = json_decode((string)file_get_contents($manifestFile), true);
            if (is_array($manifest) && isset($manifest[$safePath]['integrity'])) {
                return (string)$manifest[$safePath]['integrity'];
            }
        }

        return '';
    }
}
