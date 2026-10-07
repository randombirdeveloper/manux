<?php

declare(strict_types=1);

namespace App\Adapters\Asset;

use App\Core\Path;

final class RouteAssetPlanner
{
    private AssetDependencyResolver $dependencyResolver;
    private string $manifestPath;
    private ?array $manifestCache = null;

    public function __construct(
        ?AssetDependencyResolver $dependencyResolver = null,
        ?string $manifestPath = null
    ) {
        $this->dependencyResolver = $dependencyResolver ?? new AssetDependencyResolver();
        $this->manifestPath = $manifestPath ?? Path::base('public/build/manifest.json');
    }

    public function planForRoute(string $routeName, string $scope = 'web', array $assets = []): AssetRenderPlan
    {
        $matching = [];
        foreach ($assets as $asset) {
            $assetScope = (string)($asset['scope'] ?? 'web');
            $routes = (array)($asset['routes'] ?? []);

            if ($assetScope !== 'global' && $assetScope !== $scope) {
                continue;
            }

            if (!empty($routes) && !in_array($routeName, $routes, true) && !in_array('*', $routes, true)) {
                continue;
            }

            $matching[] = $asset;
        }

        $sorted = $this->dependencyResolver->resolve($matching);
        $manifest = $this->loadManifest();

        $scripts = [];
        $styles = [];

        foreach ($sorted as $item) {
            $rawPath = (string)($item['path'] ?? '');
            $resolvedPath = $manifest[$rawPath]['file'] ?? $manifest[$rawPath] ?? $rawPath;
            if (!str_starts_with($resolvedPath, '/') && !str_starts_with($resolvedPath, 'http')) {
                $resolvedPath = '/' . ltrim($resolvedPath, '/');
            }

            $type = (string)($item['type'] ?? (str_ends_with($rawPath, '.css') ? 'style' : 'script'));
            if ($type === 'style') {
                $styles[] = [
                    'handle' => $item['handle'] ?? '',
                    'src' => $resolvedPath,
                    'media' => $item['media'] ?? 'all',
                ];
            } else {
                $scripts[] = [
                    'handle' => $item['handle'] ?? '',
                    'src' => $resolvedPath,
                    'type' => $item['module'] ?? true ? 'module' : 'text/javascript',
                    'loading' => $item['loading'] ?? 'defer',
                ];
            }
        }

        return new AssetRenderPlan($scripts, $styles);
    }

    private function loadManifest(): array
    {
        if ($this->manifestCache !== null) {
            return $this->manifestCache;
        }

        if (file_exists($this->manifestPath)) {
            $raw = file_get_contents($this->manifestPath);
            if ($raw !== false) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $this->manifestCache = $decoded;
                    return $this->manifestCache;
                }
            }
        }

        $this->manifestCache = [];
        return $this->manifestCache;
    }
}
