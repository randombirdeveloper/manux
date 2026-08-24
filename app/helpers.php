<?php

declare(strict_types=1);

require_once __DIR__ . '/Core/PsrInterfaces.php';

use App\Core\Container;
use App\I18n\Translator;

if (!function_exists('app')) {
    function app(?string $abstract = null): mixed
    {
        static $container = null;

        if ($container === null) {
            $container = Container::getInstance();
        }

        if ($abstract === null) {
            return $container;
        }

        return $container->get($abstract);
    }
}

if (!function_exists('__')) {
    function __(string $key, array $replace = [], ?string $locale = null): string
    {
        if (app()->has(Translator::class)) {
            $translator = app()->get(Translator::class);
            return $translator->trans($key, $replace, $locale);
        }

        static $fallbackTranslator = null;
        if ($fallbackTranslator === null) {
            $fallbackTranslator = new Translator();
        }
        return $fallbackTranslator->trans($key, $replace, $locale);
    }
}

if (!function_exists('trans')) {
    function trans(string $key, array $replace = [], ?string $locale = null): string
    {
        return __($key, $replace, $locale);
    }
}

if (!function_exists('trans_choice')) {
    function trans_choice(string $key, int|float $number, array $replace = [], ?string $locale = null): string
    {
        if (app()->has(Translator::class)) {
            $translator = app()->get(Translator::class);
            return $translator->choice($key, $number, $replace, $locale);
        }

        static $fallbackTranslator = null;
        if ($fallbackTranslator === null) {
            $fallbackTranslator = new Translator();
        }
        return $fallbackTranslator->choice($key, $number, $replace, $locale);
    }
}

if (!function_exists('site_url')) {
    function site_url(string $path = ''): string
    {
        static $settingsManager = null;
        if ($settingsManager === null) {
            $settingsManager = new \App\Settings\SettingsSchemaManager();
        }
        $baseUrl = rtrim((string)$settingsManager->getSetting('site_url', 'http://localhost:8080'), '/');
        $path = ltrim($path, '/');
        return $path === '' ? $baseUrl : "{$baseUrl}/{$path}";
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        return site_url($path);
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        static $settingsManager = null;
        if ($settingsManager === null) {
            $settingsManager = new \App\Settings\SettingsSchemaManager();
        }
        $assetsDir = trim((string)$settingsManager->getSetting('assets_dir', 'assets'), '/');
        $path = ltrim($path, '/');
        if (str_starts_with($path, "{$assetsDir}/")) {
            $path = substr($path, strlen("{$assetsDir}/"));
        } elseif (str_starts_with($path, "assets/")) {
            $path = substr($path, 7);
        }
        return site_url("{$assetsDir}/{$path}");
    }
}

if (!function_exists('theme_asset')) {
    function theme_asset(string $path, string $theme = 'default'): string
    {
        static $settingsManager = null;
        if ($settingsManager === null) {
            $settingsManager = new \App\Settings\SettingsSchemaManager();
        }
        $themesDir = trim((string)$settingsManager->getSetting('themes_dir', 'themes'), '/');
        $path = ltrim($path, '/');
        return site_url("{$themesDir}/{$theme}/assets/{$path}");
    }
}

if (!function_exists('route')) {
    function route(string $name, array $params = [], ?string $locale = null): string
    {
        static $flatRegistry = null;
        if ($flatRegistry === null) {
            $tree = require __DIR__ . '/../routes/route_registry.php';
            $flatRegistry = [];

            if (isset($tree['public'])) {
                foreach ($tree['public'] as $key => $def) {
                    $flatRegistry[$key] = $def;
                }
            }

            if (isset($tree['admin'])) {
                $adminPrefixHref = $tree['admin']['prefix_href'] ?? '';
                $adminPrefixSlug = $tree['admin']['prefix_slug'] ?? '/admin';
                if (isset($tree['admin']['children'])) {
                    foreach ($tree['admin']['children'] as $key => $def) {
                        $def['prefix_href'] = $adminPrefixHref;
                        $def['prefix_slug'] = $adminPrefixSlug;
                        $flatRegistry[$key] = $def;
                    }
                }
            }

            // Fallback for direct top-level keys
            foreach ($tree as $key => $def) {
                if (!isset($flatRegistry[$key]) && is_array($def) && isset($def['slug'])) {
                    $flatRegistry[$key] = $def;
                }
            }
        }

        $routeDef = $flatRegistry[$name] ?? null;
        if ($routeDef === null) {
            return site_url($name);
        }

        $prefixHref = $routeDef['prefix_href'] ?? '';
        $childHref = $routeDef['href'] ?? '';
        $fallbackPrefixSlug = $routeDef['prefix_slug'] ?? '';
        $fallbackChildSlug = $routeDef['slug'] ?? '';

        $prefix = $prefixHref !== '' ? __($prefixHref, [], $locale) : '';
        if ($prefix === $prefixHref) {
            $prefix = $fallbackPrefixSlug;
        }

        $child = $childHref !== '' ? __($childHref, [], $locale) : '';
        if ($child === $childHref) {
            $child = $fallbackChildSlug;
        }

        $pathTemplate = '/' . trim(trim($prefix, '/') . '/' . trim($child, '/'), '/');
        if ($pathTemplate === '//') {
            $pathTemplate = '/';
        }

        foreach ($params as $key => $val) {
            $pathTemplate = str_replace("{{$key}}", (string)$val, $pathTemplate);
        }

        return site_url($pathTemplate);
    }
}
