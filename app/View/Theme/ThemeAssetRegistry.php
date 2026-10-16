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
        foreach ($registry as $handle => $asset) {
            if (!empty($asset['theme_managed'])) {
                unset($registry[$handle], $enqueuedStyles[$handle], $enqueuedScripts[$handle]);
            }
        }
        $definitions = self::currentDefinitions();
        foreach ($definitions as $handle => $definition) {
            $registry[$handle] = $definition;
            if (($definition['scope'] ?? 'forum') === $scope) {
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
        $data = json_decode((string)file_get_contents($manifest->basePath . '/extension.json'), true);
        $resources = is_array($data) ? (array)($data['resources']['assets'] ?? []) : [];
        $definitions = [];
        foreach ($resources as $resource) {
            if (!is_array($resource) || empty($resource['handle']) || empty($resource['path'])) {
                continue;
            }
            $path = (string)$resource['path'];
            if (str_starts_with($path, 'assets/')) {
                $path = substr($path, 7);
            }
            $type = strtolower((string)($resource['type'] ?? pathinfo($path, PATHINFO_EXTENSION)));
            $isStyle = in_array($type, ['asset', 'style', 'css'], true) && str_ends_with($path, '.css');
            $attributes = (array)($resource['attributes'] ?? []);
            $loading = (string)($resource['loading'] ?? 'defer');
            if (!$isStyle && $loading !== 'sync') {
                $attributes[$loading] = $loading;
            }
            $definitions[(string)$resource['handle']] = [
                'type' => $isStyle ? 'css' : 'js',
                'src' => 'theme_asset:' . $path,
                'attributes' => $attributes,
                'in_footer' => (bool)($resource['in_footer'] ?? true),
                'dependencies' => array_values((array)($resource['dependencies'] ?? [])),
                'scope' => (string)($resource['scope'] ?? 'forum'),
                'theme_managed' => true,
            ];
        }
        if ($slug !== ThemeManifest::BASE_SLUG && $definitions === [] && is_file($manifest->basePath . '/assets/css/theme.css')) {
            $definitions['theme.' . $slug] = [
                'type' => 'css',
                'src' => 'theme_asset:css/theme.css',
                'attributes' => [],
                'in_footer' => false,
                'dependencies' => [],
                'scope' => 'forum',
                'theme_managed' => true,
            ];
        }
        return $definitions;
    }
}
