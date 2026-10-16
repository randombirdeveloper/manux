<?php

declare(strict_types=1);

namespace App\View;

use App\View\Theme\ThemeContext;
use App\View\Theme\ThemeManifest;
use InvalidArgumentException;

class ThemeManager
{
    private string $activeTheme;
    private string $themesPath;
    private ?string $previewTheme = null;
    private bool $includeInstalledThemes;
    private array $manifestCache = [];

    public function __construct(string $activeTheme = 'default', ?string $themesPath = null)
    {
        $this->activeTheme = $activeTheme;
        $this->themesPath = $themesPath ?? \App\Core\Path::themes();
        $this->includeInstalledThemes = $themesPath === null;
    }

    public function getActiveTheme(): string
    {
        return $this->previewTheme ?? $this->activeTheme;
    }

    public function setActiveTheme(string $theme): void
    {
        $safeTheme = \App\Security\PathSanitizer::sanitizeFilename($theme);
        if ($this->getThemeManifest($safeTheme) === null) {
            throw new InvalidArgumentException(__('theme.v5.activation_invalid'));
        }
        $this->activeTheme = $safeTheme;
    }

    public function setPreviewTheme(?string $theme): void
    {
        if ($theme === null) {
            $this->previewTheme = null;
            return;
        }
        $safeTheme = \App\Security\PathSanitizer::sanitizeFilename($theme);
        if ($this->getThemeManifest($safeTheme) === null) {
            throw new InvalidArgumentException(__('theme.v5.preview_invalid'));
        }
        $this->previewTheme = $safeTheme;
    }

    public function applyPreviewToken(string $token, string $subject = '', ?\App\View\Theme\ThemePreviewToken $verifier = null): bool
    {
        $slug = ($verifier ?? new \App\View\Theme\ThemePreviewToken())->verify($token, $subject);
        if ($slug === null || $this->getThemeManifest($slug) === null) {
            return false;
        }
        $this->previewTheme = $slug;
        return true;
    }

    public function getParentTheme(?string $theme = null): ?string
    {
        $current = $theme ?? $this->getActiveTheme();
        return $this->getThemeManifest($current)?->parent;
    }

    public function resolveTemplate(string $template): string
    {
        $safeTemplate = \App\Security\PathSanitizer::sanitizePath($template);
        $context = $this->getContext();
        if ($this->isSystemTemplate($safeTemplate)) {
            foreach ([$context->baseTheme->templateDirectory(), $context->baseTheme->basePath] as $directory) {
                foreach (['twig', 'php'] as $extension) {
                    $path = "{$directory}/{$safeTemplate}.{$extension}";
                    if (is_file($path)) {
                        return $path;
                    }
                }
            }
            return $context->baseTheme->templateDirectory() . "/{$safeTemplate}.twig";
        }
        foreach ($context->templateDirectories() as $directory) {
            $twigPath = "{$directory}/{$safeTemplate}.twig";
            if (is_file($twigPath)) {
                return $twigPath;
            }
            if (str_starts_with($directory, $context->baseTheme->basePath)) {
                $phpPath = "{$directory}/{$safeTemplate}.php";
                if (is_file($phpPath)) {
                    return $phpPath;
                }
            }
        }
        return $context->baseTheme->templateDirectory() . "/{$safeTemplate}.twig";
    }

    public function themeAsset(string $path, bool $isDev = false): string
    {
        $current = \App\Security\PathSanitizer::sanitizeFilename($this->getActiveTheme());
        $safePath = \App\Security\PathSanitizer::sanitizePath($path);

        if ($isDev) {
            return "http://localhost:5173/themes/{$current}/{$safePath}";
        }

        foreach ([$current, ThemeManifest::BASE_SLUG] as $theme) {
            $themeDirectory = $this->resolveThemeDirectory($theme);
            if ($themeDirectory === null) {
                continue;
            }
            $manifestFile = "{$themeDirectory}/manifest.json";
            if (file_exists($manifestFile)) {
                $manifest = json_decode((string)file_get_contents($manifestFile), true);
                if (isset($manifest[$safePath]['file'])) {
                    return "/build/" . $manifest[$safePath]['file'];
                }
                if (isset($manifest[$safePath]) && is_string($manifest[$safePath])) {
                    return "/themes/{$theme}/" . $manifest[$safePath];
                }
            }
            if (is_file($themeDirectory . '/' . $safePath)) {
                return "/themes/{$theme}/{$safePath}";
            }
        }
        return "/themes/" . ThemeManifest::BASE_SLUG . "/{$safePath}";
    }

    public function themeAssetIntegrity(string $path): string
    {
        $current = \App\Security\PathSanitizer::sanitizeFilename($this->getActiveTheme());
        $safePath = \App\Security\PathSanitizer::sanitizePath($path);

        $themeDirectory = $this->resolveThemeDirectory($current) ?? "{$this->themesPath}/{$current}";
        $manifestFile = "{$themeDirectory}/manifest.json";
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
        $themeDirectory = $this->resolveThemeDirectory($safeTheme);
        $manifestFile = ($themeDirectory ?? "{$this->themesPath}/{$safeTheme}") . '/extension.json';
        if (file_exists($manifestFile)) {
            $data = json_decode((string)file_get_contents($manifestFile), true);
            if (is_array($data)) {
                $themeBlock = (array)($data['theme'] ?? []);
                return array_merge($data, $themeBlock);
            }
        }
        return null;
    }

    public function getAvailableThemes(): array
    {
        $themes = [];
        if (!is_dir($this->themesPath)) {
            return $themes;
        }

        $dirs = glob("{$this->themesPath}/*", GLOB_ONLYDIR) ?: [];
        if ($this->includeInstalledThemes) {
            $dirs = array_merge($dirs, glob(\App\Core\Path::base('extensions/installed/*'), GLOB_ONLYDIR) ?: []);
        }
        if ($dirs !== []) {
            foreach ($dirs as $dir) {
                $name = basename($dir);
                if ($this->getThemeManifest($name) === null) {
                    continue;
                }
                $config = $this->getThemeConfig($name) ?? ['name' => ucfirst($name), 'version' => '1.0.0'];
                $themes[] = array_merge([
                    'slug' => $name,
                    'is_active' => ($name === $this->getActiveTheme()),
                ], $config);
            }
        }

        return $themes;
    }

    public function getContext(string $locale = 'en', bool $rightToLeft = false, string $tenantId = 'default'): ThemeContext
    {
        $baseTheme = $this->getThemeManifest(ThemeManifest::BASE_SLUG);
        if ($baseTheme === null) {
            throw new InvalidArgumentException(__('theme.v5.base_missing'));
        }
        $activeTheme = $this->getThemeManifest($this->getActiveTheme()) ?? $baseTheme;
        return new ThemeContext(
            theme: $activeTheme,
            baseTheme: $baseTheme,
            locale: $locale,
            rightToLeft: $rightToLeft,
            tenantId: $tenantId,
            preview: $this->previewTheme !== null
        );
    }

    public function getTemplateSearchPaths(): array
    {
        return $this->getContext()->templateDirectories();
    }

    public function getThemeManifest(string $theme): ?ThemeManifest
    {
        $safeTheme = \App\Security\PathSanitizer::sanitizeFilename($theme);
        if (array_key_exists($safeTheme, $this->manifestCache)) {
            return $this->manifestCache[$safeTheme];
        }
        $directory = $this->resolveThemeDirectory($safeTheme);
        if ($directory === null) {
            return $this->manifestCache[$safeTheme] = null;
        }
        try {
            return $this->manifestCache[$safeTheme] = ThemeManifest::fromDirectory($directory);
        } catch (\Throwable) {
            return $this->manifestCache[$safeTheme] = null;
        }
    }

    public function resolveThemeDirectory(string $theme): ?string
    {
        $safeTheme = \App\Security\PathSanitizer::sanitizeFilename($theme);
        $candidates = [
            "{$this->themesPath}/{$safeTheme}",
        ];
        if ($this->includeInstalledThemes) {
            $candidates[] = \App\Core\Path::base('extensions/installed/' . $safeTheme);
        }
        foreach ($candidates as $candidate) {
            if (is_dir($candidate)) {
                return $candidate;
            }
        }
        return null;
    }

    private function isSystemTemplate(string $template): bool
    {
        return str_starts_with($template, 'admin/')
            || str_starts_with($template, 'layouts/admin')
            || str_starts_with($template, 'system/');
    }
}
