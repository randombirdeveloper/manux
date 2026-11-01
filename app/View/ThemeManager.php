<?php

declare(strict_types=1);

namespace App\View;

use App\View\Theme\ThemeAssetResolver;
use App\View\Theme\ThemeCascadeResolver;
use App\View\Theme\ThemeContext;
use App\View\Theme\ThemeManifest;
use App\View\Theme\ThemeManifestRepository;
use InvalidArgumentException;

class ThemeManager
{
    private string $activeTheme;
    private string $themesPath;
    private ?string $previewTheme = null;
    private ThemeManifestRepository $manifestRepository;
    private ThemeCascadeResolver $cascadeResolver;
    private ThemeAssetResolver $assetResolver;
    private array $searchPathsCache = [];
    private array $resolvedTemplateCache = [];
    private array $contextCache = [];

    public function __construct(string $activeTheme = 'default', ?string $themesPath = null)
    {
        $this->activeTheme = $activeTheme;
        $this->themesPath = $themesPath ?? \App\Core\Path::themes();
        $includeInstalled = $themesPath === null;
        $this->manifestRepository = new ThemeManifestRepository($this->themesPath, $includeInstalled);
        $this->cascadeResolver = new ThemeCascadeResolver($this->manifestRepository);
        $this->assetResolver = new ThemeAssetResolver($this->manifestRepository, $this->themesPath);
    }

    public function getManifestRepository(): ThemeManifestRepository
    {
        return $this->manifestRepository;
    }

    public function getCascadeResolver(): ThemeCascadeResolver
    {
        return $this->cascadeResolver;
    }

    public function getAssetResolver(): ThemeAssetResolver
    {
        return $this->assetResolver;
    }

    public function getActiveTheme(): string
    {
        return $this->previewTheme ?? $this->activeTheme;
    }

    public function getThemesPath(): string
    {
        return $this->themesPath;
    }

    public function setActiveTheme(string $theme): void
    {
        $safeTheme = \App\Security\PathSanitizer::sanitizeFilename($theme);
        if ($this->getThemeManifest($safeTheme) === null) {
            throw new InvalidArgumentException(__('theme.v5.activation_invalid'));
        }
        $this->activeTheme = $safeTheme;
        $this->searchPathsCache = [];
        $this->resolvedTemplateCache = [];
        $this->contextCache = [];
    }

    public function setPreviewTheme(?string $theme): void
    {
        if ($theme === null) {
            $this->previewTheme = null;
            $this->searchPathsCache = [];
            $this->resolvedTemplateCache = [];
            $this->contextCache = [];
            return;
        }
        $safeTheme = \App\Security\PathSanitizer::sanitizeFilename($theme);
        if ($this->getThemeManifest($safeTheme) === null) {
            throw new InvalidArgumentException(__('theme.v5.preview_invalid'));
        }
        $this->previewTheme = $safeTheme;
        $this->searchPathsCache = [];
        $this->resolvedTemplateCache = [];
        $this->contextCache = [];
    }

    public function applyPreviewToken(string $token, string $subject = '', ?\App\View\Theme\ThemePreviewToken $verifier = null): bool
    {
        $slug = ($verifier ?? new \App\View\Theme\ThemePreviewToken())->verify($token, $subject);
        if ($slug === null || $this->getThemeManifest($slug) === null) {
            return false;
        }
        $this->previewTheme = $slug;
        $this->searchPathsCache = [];
        $this->resolvedTemplateCache = [];
        $this->contextCache = [];
        return true;
    }

    public function getParentTheme(?string $theme = null): ?string
    {
        $current = $theme ?? $this->getActiveTheme();
        return $this->getThemeManifest($current)?->parent;
    }

    public function resolveTemplate(string $template): string
    {
        $cacheKey = $this->getActiveTheme() . ':' . $template;
        if (isset($this->resolvedTemplateCache[$cacheKey])) {
            return $this->resolvedTemplateCache[$cacheKey];
        }
        return $this->resolvedTemplateCache[$cacheKey] = $this->cascadeResolver->resolveTemplate($template, $this->getContext());
    }

    public function themeAsset(string $path, bool $isDev = false): string
    {
        return $this->assetResolver->resolveAsset($path, $this->getActiveTheme(), $isDev);
    }

    public function themeAssetIntegrity(string $path): string
    {
        return $this->assetResolver->resolveIntegrity($path, $this->getActiveTheme());
    }

    public function getThemeConfig(string $themeName): ?array
    {
        return $this->manifestRepository->getConfig($themeName);
    }

    public function getAvailableThemes(): array
    {
        return $this->manifestRepository->getAvailableThemes($this->getActiveTheme());
    }

    public function getContext(string $locale = 'en', bool $rightToLeft = false, string $tenantId = 'default'): ThemeContext
    {
        $cacheKey = $this->getActiveTheme() . ':' . $locale . ':' . ($rightToLeft ? '1' : '0') . ':' . $tenantId . ':' . ($this->previewTheme !== null ? '1' : '0');
        if (isset($this->contextCache[$cacheKey])) {
            return $this->contextCache[$cacheKey];
        }

        $baseTheme = $this->getThemeManifest(ThemeManifest::BASE_SLUG);
        if ($baseTheme === null) {
            throw new InvalidArgumentException(__('theme.v5.base_missing'));
        }
        $activeTheme = $this->getThemeManifest($this->getActiveTheme()) ?? $baseTheme;
        $hierarchy = $this->cascadeResolver->resolveHierarchy($activeTheme, $baseTheme);
        return $this->contextCache[$cacheKey] = new ThemeContext(
            theme: $activeTheme,
            baseTheme: $baseTheme,
            locale: $locale,
            rightToLeft: $rightToLeft,
            tenantId: $tenantId,
            preview: $this->previewTheme !== null,
            parentChain: $hierarchy
        );
    }

    public function getTemplateSearchPaths(): array
    {
        $active = $this->getActiveTheme();
        if (isset($this->searchPathsCache[$active])) {
            return $this->searchPathsCache[$active];
        }
        return $this->searchPathsCache[$active] = $this->getContext()->templateDirectories();
    }

    public function getThemeManifest(string $theme): ?ThemeManifest
    {
        return $this->manifestRepository->getManifest($theme);
    }

    public function resolveThemeDirectory(string $theme): ?string
    {
        return $this->manifestRepository->resolveDirectory($theme);
    }
}
