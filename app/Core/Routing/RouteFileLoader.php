<?php

declare(strict_types=1);

namespace App\Core\Routing;

final class RouteFileLoader
{
    private static array $memoryCache = [];
    private static ?array $diskCache = null;
    private static bool $diskDirty = false;

    public static function load(string $filePath, RouteScope $scope, ?string $prefix = null): array
    {
        $base = rtrim(str_replace('\\', '/', \App\Core\Path::base()), '/') . '/';
        $normPath = str_replace('\\', '/', $filePath);
        $relKey = str_starts_with($normPath, $base) ? substr($normPath, strlen($base)) : $normPath;
        $cacheKey = $relKey . '|' . $scope->value . '|' . ($prefix ?? '');
        if (isset(self::$memoryCache[$cacheKey])) {
            return self::$memoryCache[$cacheKey];
        }

        $disk = self::getDiskCache();
        if (str_starts_with($normPath, $base) && isset($disk[$cacheKey]) && is_array($disk[$cacheKey]['items'] ?? null)) {
            $definitions = [];
            foreach ($disk[$cacheKey]['items'] as $item) {
                if (is_array($item)) {
                    $definitions[] = RouteDefinition::fromArray($item, $scope, $prefix);
                }
            }
            return self::$memoryCache[$cacheKey] = $definitions;
        }

        $resolvedPath = \App\Core\FileLoader::path($filePath);
        $mtime = (int)@filemtime($resolvedPath) + (int)@filemtime(dirname($resolvedPath));
        if (isset($disk[$cacheKey]) && ($disk[$cacheKey]['mtime'] ?? 0) === $mtime && is_array($disk[$cacheKey]['items'] ?? null)) {
            $definitions = [];
            foreach ($disk[$cacheKey]['items'] as $item) {
                if (is_array($item)) {
                    $definitions[] = RouteDefinition::fromArray($item, $scope, $prefix);
                }
            }
            return self::$memoryCache[$cacheKey] = $definitions;
        }

        $routes = \App\Core\FileLoader::load($filePath);
        if (!is_array($routes)) {
            return [];
        }

        $definitions = [];
        $serialized = [];
        $canCache = $mtime > 0;
        foreach ($routes as $route) {
            $def = $route instanceof RouteDefinition
                ? $route
                : (is_array($route) ? RouteDefinition::fromArray($route, $scope, $prefix) : null);
            if ($def !== null) {
                $definitions[] = $def;
                if ($def->getCallback() instanceof \Closure) {
                    $canCache = false;
                } elseif ($canCache) {
                    $serialized[] = $def->toArray();
                }
            }
        }

        if ($canCache) {
            self::$diskCache[$cacheKey] = ['mtime' => $mtime, 'items' => $serialized];
            self::schedulePersistDiskCache();
        }

        return self::$memoryCache[$cacheKey] = $definitions;
    }

    public static function loadForRouter(\App\Http\Router $router, string $filePath): void
    {
        \App\Core\FileLoader::load($filePath, ['router' => $router]);
    }

    private static function getDiskCache(): array
    {
        if (self::$diskCache !== null) {
            return self::$diskCache;
        }
        $cacheFile = \App\Core\Path::storage('framework/cache/route-files.cache.php');
        if (is_file($cacheFile)) {
            $loaded = \App\Core\FileLoader::load($cacheFile);
            if (is_array($loaded)) {
                return self::$diskCache = $loaded;
            }
        }
        return self::$diskCache = [];
    }

    private static function schedulePersistDiskCache(): void
    {
        if (self::$diskDirty) {
            return;
        }
        self::$diskDirty = true;
        register_shutdown_function(static function (): void {
            if (!self::$diskDirty || self::$diskCache === null) {
                return;
            }
            $cacheDir = \App\Core\Path::storage('framework/cache');
            if (!is_dir($cacheDir) && !@mkdir($cacheDir, 0775, true) && !is_dir($cacheDir)) {
                return;
            }
            $cacheFile = $cacheDir . '/route-files.cache.php';
            $tmpFile = $cacheFile . '.' . getmypid() . '.tmp';
            $code = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export(self::$diskCache, true) . ";\n";
            if (@file_put_contents($tmpFile, $code, LOCK_EX) !== false) {
                @rename($tmpFile, $cacheFile);
            }
        });
    }
}
