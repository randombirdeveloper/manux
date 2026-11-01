<?php

declare(strict_types=1);

namespace App\Core;

final class ContainerCacheManager
{
    public static function getCachePath(): string
    {
        return Path::storage('framework/cache/container.cache.php');
    }

    public static function compileCache(array $bindings, array $singletons, array $scoped, ?string $cachePath = null): int
    {
        $path = $cachePath ?? self::getCachePath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $serializableBindings = [];
        foreach ($bindings as $abstract => $concrete) {
            if (is_string($concrete)) {
                $serializableBindings[$abstract] = $concrete;
            }
        }

        $serializableSingletons = [];
        foreach ($singletons as $abstract => $val) {
            if (isset($serializableBindings[$abstract])) {
                $serializableSingletons[$abstract] = true;
            }
        }

        $serializableScoped = [];
        foreach ($scoped as $abstract => $val) {
            if (isset($serializableBindings[$abstract])) {
                $serializableScoped[$abstract] = true;
            }
        }

        $data = [
            'bindings' => $serializableBindings,
            'singletons' => $serializableSingletons,
            'scoped' => $serializableScoped,
        ];

        $content = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($data, true) . ";\n";
        file_put_contents($path, $content, LOCK_EX);

        return count($serializableBindings);
    }

    public static function loadCompiledCache(array &$bindings, array &$singletons, array &$scoped, ?string $cachePath = null): bool
    {
        $path = $cachePath ?? self::getCachePath();
        if (!file_exists($path)) {
            return false;
        }

        $data = ConfigLoader::loadFile($path);
        if (!is_array($data)) {
            return false;
        }

        if (isset($data['bindings']) && is_array($data['bindings'])) {
            $bindings = array_merge($bindings, $data['bindings']);
        }
        if (isset($data['singletons']) && is_array($data['singletons'])) {
            $singletons = array_merge($singletons, $data['singletons']);
        }
        if (isset($data['scoped']) && is_array($data['scoped'])) {
            $scoped = array_merge($scoped, $data['scoped']);
        }

        return true;
    }

    public static function clearCache(?string $cachePath = null): bool
    {
        $path = $cachePath ?? self::getCachePath();
        if (file_exists($path)) {
            return unlink($path);
        }
        return false;
    }
}
