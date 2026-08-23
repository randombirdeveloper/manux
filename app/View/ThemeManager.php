<?php

declare(strict_types=1);

namespace App\View;

class ThemeManager
{
    private string $activeTheme;
    private string $parentTheme;
    private string $themesPath;
    private ?string $previewTheme = null;

    public function __construct(string $activeTheme = 'default', ?string $themesPath = null)
    {
        $this->activeTheme = $activeTheme;
        $this->parentTheme = 'default';
        $this->themesPath = $themesPath ?? __DIR__ . '/../../themes';
    }

    public function getActiveTheme(): string
    {
        return $this->previewTheme ?? $this->activeTheme;
    }

    public function setActiveTheme(string $theme): void
    {
        $this->activeTheme = $theme;
    }

    public function setPreviewTheme(?string $theme): void
    {
        $this->previewTheme = $theme;
    }

    public function resolveTemplate(string $template): string
    {
        $current = $this->getActiveTheme();

        // 1. Check active theme
        $activeFile = "{$this->themesPath}/{$current}/{$template}.php";
        if (file_exists($activeFile)) {
            return $activeFile;
        }

        // 2. Check parent theme fallback
        if ($current !== $this->parentTheme) {
            $parentFile = "{$this->themesPath}/{$this->parentTheme}/{$template}.php";
            if (file_exists($parentFile)) {
                return $parentFile;
            }
        }

        // 3. Fallback to default template inside app/View/templates
        return __DIR__ . "/templates/{$template}.php";
    }

    public function themeAsset(string $path, bool $isDev = false): string
    {
        $current = $this->getActiveTheme();

        if ($isDev) {
            return "http://localhost:5173/themes/{$current}/{$path}";
        }

        $manifestFile = "{$this->themesPath}/{$current}/manifest.json";
        if (file_exists($manifestFile)) {
            $manifest = json_decode((string)file_get_contents($manifestFile), true);
            if (isset($manifest[$path]['file'])) {
                return "/build/" . $manifest[$path]['file'];
            }
            if (isset($manifest[$path])) {
                return "/themes/{$current}/" . $manifest[$path];
            }
        }

        return "/themes/{$current}/{$path}";
    }

}
