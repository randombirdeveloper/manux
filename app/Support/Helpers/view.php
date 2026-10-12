<?php

declare(strict_types=1);

use App\Core\Container;
use App\I18n\Translator;

\App\Core\FileLoader::requireOnce('helpers.view_components');

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        static $manifest = null;
        $manifest ??= new \App\View\AssetManifest();
        return $manifest->url($path);
    }
}

if (!function_exists('asset_integrity')) {
    function asset_integrity(string $path): string
    {
        static $manifest = null;
        $manifest ??= new \App\View\AssetManifest();
        return $manifest->integrity($path);
    }
}

if (!function_exists('theme_asset')) {
    function theme_asset(string $path, string $theme = 'default'): string
    {
        static $themeManager = null;
        if ($themeManager === null) {
            $themeManager = new \App\View\ThemeManager();
        }
        $cleanPath = ltrim($path, '/');
        $assetPath = str_starts_with($cleanPath, 'assets/') ? $cleanPath : "assets/{$cleanPath}";
        $activeTheme = $themeManager->getActiveTheme();
        if ($theme !== $activeTheme) {
            $themeManager->setActiveTheme($theme);
        }
        $resolved = $themeManager->themeAsset($assetPath);
        if ($theme !== $activeTheme) {
            $themeManager->setActiveTheme($activeTheme);
        }
        return site_url(ltrim($resolved, '/'));
    }
}

if (!function_exists('theme_asset_integrity')) {
    function theme_asset_integrity(string $path, string $theme = 'default'): string
    {
        static $themeManager = null;
        if ($themeManager === null) {
            $themeManager = new \App\View\ThemeManager();
        }
        $cleanPath = ltrim($path, '/');
        $assetPath = str_starts_with($cleanPath, 'assets/') ? $cleanPath : "assets/{$cleanPath}";
        $activeTheme = $themeManager->getActiveTheme();
        if ($theme !== $activeTheme) {
            $themeManager->setActiveTheme($theme);
        }
        $integrity = $themeManager->themeAssetIntegrity($assetPath);
        if ($theme !== $activeTheme) {
            $themeManager->setActiveTheme($activeTheme);
        }
        return $integrity;
    }
}

if (!function_exists('load_partial')) {
    function load_partial(string $name, array $data = []): void
    {
        static $themeManager = null;
        if ($themeManager === null) {
            $themeManager = new \App\View\ThemeManager();
        }
        $cleanName = ltrim($name, '/');
        if (!str_starts_with($cleanName, 'partials/')) {
            $potentialPartial = $themeManager->resolveTemplate("partials/{$cleanName}");
            if (file_exists($potentialPartial)) {
                \App\Core\FileLoader::include($potentialPartial, $data);
                return;
            }
        }
        $partialPath = $themeManager->resolveTemplate($cleanName);
        \App\Core\FileLoader::include($partialPath, $data);
    }
}

if (!function_exists('theme_partial')) {
    function theme_partial(string $name, array $data = []): void
    {
        load_partial($name, $data);
    }
}

if (!function_exists('load_content')) {
    function load_content(?string $default = null): void
    {
        echo \App\View\LayoutContext::get($default ?? '');
    }
}

if (!function_exists('render_content')) {
    function render_content(?string $default = null): string
    {
        return \App\View\LayoutContext::get($default ?? '');
    }
}

if (!function_exists('layout_content')) {
    function layout_content(?string $default = null): string
    {
        return \App\View\LayoutContext::get($default ?? '');
    }
}

if (!function_exists('has_content')) {
    function has_content(): bool
    {
        return \App\View\LayoutContext::has();
    }
}

if (!function_exists('start_section')) {
    function start_section(string $name): void
    {
        \App\View\LayoutContext::startSection($name);
    }
}

if (!function_exists('end_section')) {
    function end_section(): void
    {
        \App\View\LayoutContext::endSection();
    }
}

if (!function_exists('render_section')) {
    function render_section(string $name, ?string $default = null): string
    {
        return \App\View\LayoutContext::getSection($name, $default ?? '');
    }
}

if (!function_exists('load_section')) {
    function load_section(string $name, ?string $default = null): void
    {
        echo \App\View\LayoutContext::getSection($name, $default ?? '');
    }
}

if (!function_exists('has_section')) {
    function has_section(string $name): bool
    {
        return \App\View\LayoutContext::hasSection($name);
    }
}

if (!function_exists('extend_layout')) {
    function extend_layout(string $layout, array $data = [], ?string $content = null): void
    {
        static $themeManager = null;
        if ($themeManager === null) {
            $themeManager = new \App\View\ThemeManager();
        }
        $cleanName = ltrim($layout, '/');
        if (!str_starts_with($cleanName, 'layouts/')) {
            $cleanName = "layouts/{$cleanName}";
        }
        $layoutPath = $themeManager->resolveTemplate($cleanName);
        if ($content !== null) {
            $data['content'] = $content;
        }
        \App\Core\FileLoader::include($layoutPath, $data);
    }
}

if (!function_exists('header_config')) {
    function header_config(?string $key = null, mixed $default = null): mixed
    {
        $instance = \App\View\Theme\HeaderConfig::getInstance();
        if ($key === null) {
            return $instance;
        }
        return $instance->get($key, $default);
    }
}

if (!function_exists('footer_config')) {
    function footer_config(): \App\View\Theme\FooterConfig
    {
        return \App\View\Theme\FooterConfig::getInstance();
    }
}

if (!function_exists('svg_icon')) {
    function svg_icon(string $name, string $class = '', array $attributes = []): string
    {
        return \App\View\Icons\SvgSpriteRegistry::getInstance()->render($name, $class, $attributes);
    }
}

if (!function_exists('svg_sprite')) {
    function svg_sprite(): string
    {
        return \App\View\Icons\SvgSpriteRegistry::getInstance()->renderSprite();
    }
}
