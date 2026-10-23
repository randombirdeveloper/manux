<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\Core\Container;
use App\View\ThemeManager;

final class ThemeAssetRegistry
{
    public function __construct(private readonly ThemeManager $themeManager)
    {
    }

    public static function currentDefinitions(): array
    {
        $container = Container::getInstance();
        $themeManager = $container !== null && $container->has(ThemeManager::class)
            ? $container->get(ThemeManager::class)
            : new ThemeManager();
        return (new self($themeManager))->definitions();
    }

    public static function sync(
        array &$registry,
        array &$enqueuedStyles,
        array &$enqueuedScripts,
        string $scope,
        callable $enqueue
    ): void {
        $coreDefaults = StyleRegistry::getDefaults();
        foreach ($registry as $handle => $asset) {
            if (!empty($asset['theme_managed'])) {
                unset($registry[$handle], $enqueuedStyles[$handle], $enqueuedScripts[$handle]);
                if (isset($coreDefaults[$handle])) {
                    $registry[$handle] = $coreDefaults[$handle];
                }
            }
        }
        $definitions = self::currentDefinitions();
        foreach ($definitions as $handle => $definition) {
            $registry[$handle] = $definition;
            $defScope = (string)($definition['scope'] ?? 'forum');
            if ($defScope === $scope) {
                $enqueue($handle);
            } elseif ($scope === 'auth' && str_ends_with((string)$handle, '.tokens')) {
                $enqueue($handle);
            }
        }
    }

    public function definitions(?string $theme = null): array
    {
        $slug = $theme ?? $this->themeManager->getActiveTheme();
        $manifest = $this->themeManager->getThemeManifest($slug);
        if ($manifest === null) {
            return [];
        }
        $coreDefaults = StyleRegistry::getDefaults();
        $definitions = [];

        $manifestsToLoad = [];
        if ($slug !== ThemeManifest::BASE_SLUG) {
            $baseManifest = $this->themeManager->getThemeManifest(ThemeManifest::BASE_SLUG);
            if ($baseManifest !== null) {
                $manifestsToLoad[] = $baseManifest;
            }
        }
        $manifestsToLoad[] = $manifest;

        foreach ($manifestsToLoad as $currentManifest) {
            $data = json_decode((string)file_get_contents($currentManifest->basePath . '/extension.json'), true);
            $resources = is_array($data) ? (array)($data['resources']['assets'] ?? []) : [];
            foreach ($resources as $resource) {
                if (!is_array($resource) || empty($resource['handle']) || empty($resource['path'])) {
                    continue;
                }
                $handle = (string)$resource['handle'];
                if (isset($coreDefaults[$handle])) {
                    continue;
                }
                $path = (string)$resource['path'];
                if (str_starts_with($path, 'assets/')) {
                    $path = substr($path, 7);
                }
                if (!is_file($currentManifest->basePath . '/assets/' . $path)) {
                    continue;
                }
                $type = strtolower((string)($resource['type'] ?? pathinfo($path, PATHINFO_EXTENSION)));
                $isStyle = in_array($type, ['asset', 'style', 'css'], true) && str_ends_with($path, '.css');
                $attributes = (array)($resource['attributes'] ?? []);
                $loading = (string)($resource['loading'] ?? 'defer');
                if (!$isStyle) {
                    $attributes['type'] ??= 'module';
                    if ($loading !== 'sync' && ($loading !== 'defer' || $attributes['type'] !== 'module')) {
                        $attributes[$loading] = $loading;
                    }
                }
                $definitions[$handle] = [
                    'type' => $isStyle ? 'css' : 'js',
                    'src' => 'theme_asset:' . $path,
                    'attributes' => $attributes,
                    'in_footer' => (bool)($resource['in_footer'] ?? !$isStyle),
                    'dependencies' => array_values((array)($resource['dependencies'] ?? [])),
                    'scope' => (string)($resource['scope'] ?? 'forum'),
                    'theme_managed' => true,
                ];
            }
        }

        if ($slug !== ThemeManifest::BASE_SLUG) {
            $modularCss = [
                'tokens' => 'css/tokens.css',
                'layout' => 'css/layout.css',
                'components' => 'css/components.css',
                'utilities' => 'css/utilities.css',
            ];
            $prevHandle = null;
            foreach ($modularCss as $moduleKey => $relCssPath) {
                $moduleHandle = "theme.{$slug}.{$moduleKey}";
                if (!isset($definitions[$moduleHandle]) && is_file($manifest->basePath . '/assets/' . $relCssPath)) {
                    $definitions[$moduleHandle] = [
                        'type' => 'css',
                        'src' => 'theme_asset:' . $relCssPath,
                        'attributes' => [],
                        'in_footer' => false,
                        'dependencies' => $prevHandle !== null ? [$prevHandle] : [],
                        'scope' => 'forum',
                        'theme_managed' => true,
                    ];
                }
                if (isset($definitions[$moduleHandle])) {
                    $prevHandle = $moduleHandle;
                }
            }
            $mainHandle = 'theme.' . $slug;
            if (!isset($definitions[$mainHandle]) && is_file($manifest->basePath . '/assets/css/theme.css')) {
                $definitions[$mainHandle] = [
                    'type' => 'css',
                    'src' => 'theme_asset:css/theme.css',
                    'attributes' => [],
                    'in_footer' => false,
                    'dependencies' => $prevHandle !== null ? [$prevHandle] : [],
                    'scope' => 'forum',
                    'theme_managed' => true,
                ];
            }
            $jsHandle = "theme.{$slug}.js";
            if (!isset($definitions[$jsHandle]) && is_file($manifest->basePath . '/assets/js/theme.js')) {
                $definitions[$jsHandle] = [
                    'type' => 'js',
                    'src' => 'theme_asset:js/theme.js',
                    'attributes' => ['defer' => 'defer'],
                    'in_footer' => true,
                    'dependencies' => [],
                    'scope' => 'forum',
                    'theme_managed' => true,
                ];
            }
        }
        return $definitions;
    }
}
