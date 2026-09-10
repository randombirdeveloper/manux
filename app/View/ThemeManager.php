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
        $current = \App\Security\PathSanitizer::sanitizeFilename($this->getActiveTheme());
        $safeTemplate = \App\Security\PathSanitizer::sanitizePath($template);

        $activeFile = "{$this->themesPath}/{$current}/{$safeTemplate}.php";
        if (file_exists($activeFile)) {
            return $activeFile;
        }

        if ($current !== $this->parentTheme) {
            $parentFile = "{$this->themesPath}/{$this->parentTheme}/{$safeTemplate}.php";
            if (file_exists($parentFile)) {
                return $parentFile;
            }
        }

        return __DIR__ . "/templates/{$safeTemplate}.php";
    }

    public function themeAsset(string $path, bool $isDev = false): string
    {
        $current = \App\Security\PathSanitizer::sanitizeFilename($this->getActiveTheme());
        $safePath = \App\Security\PathSanitizer::sanitizePath($path);

        if ($isDev) {
            return "http://localhost:5173/themes/{$current}/{$safePath}";
        }

        $manifestFile = "{$this->themesPath}/{$current}/manifest.json";
        if (file_exists($manifestFile)) {
            $manifest = json_decode((string)file_get_contents($manifestFile), true);
            if (isset($manifest[$safePath]['file'])) {
                return "/build/" . $manifest[$safePath]['file'];
            }
            if (isset($manifest[$safePath]) && is_string($manifest[$safePath])) {
                return "/themes/{$current}/" . $manifest[$safePath];
            }
        }

        return "/themes/{$current}/{$safePath}";
    }

    public function themeAssetIntegrity(string $path): string
    {
        $current = \App\Security\PathSanitizer::sanitizeFilename($this->getActiveTheme());
        $safePath = \App\Security\PathSanitizer::sanitizePath($path);

        $manifestFile = "{$this->themesPath}/{$current}/manifest.json";
        if (file_exists($manifestFile)) {
            $manifest = json_decode((string)file_get_contents($manifestFile), true);
            if (is_array($manifest) && isset($manifest[$safePath]['integrity'])) {
                return (string)$manifest[$safePath]['integrity'];
            }
        }

        return '';
    }

    public function getThemeConfig(string $themeName): ?array
    {
        $safeTheme = \App\Security\PathSanitizer::sanitizeFilename($themeName);
        $configFile = "{$this->themesPath}/{$safeTheme}/theme.json";
        if (file_exists($configFile)) {
            return json_decode((string)file_get_contents($configFile), true);
        }
        return null;
    }

    public function getAvailableThemes(): array
    {
        $themes = [];
        if (!is_dir($this->themesPath)) {
            return $themes;
        }

        $dirs = glob("{$this->themesPath}/*", GLOB_ONLYDIR);
        if ($dirs !== false) {
            foreach ($dirs as $dir) {
                $name = basename($dir);
                $config = $this->getThemeConfig($name) ?? ['name' => ucfirst($name), 'version' => '1.0.0'];
                $themes[] = array_merge([
                    'slug' => $name,
                    'is_active' => ($name === $this->getActiveTheme()),
                ], $config);
            }
        }

        return $themes;
    }
}

