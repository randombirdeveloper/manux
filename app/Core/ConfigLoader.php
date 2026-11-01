<?php

declare(strict_types=1);

namespace App\Core;

final class ConfigLoader
{
    private static array $directoryCache = [];

    public static function loadFile(string $filePath): mixed
    {
        return FileLoader::load($filePath);
    }

    public static function loadDirectory(string $directoryPath): array
    {
        $normPath = rtrim(str_replace('\\', '/', $directoryPath), '/');
        $defaultConfigPath = rtrim(str_replace('\\', '/', Path::config()), '/');
        if ($normPath === $defaultConfigPath && isset(self::$directoryCache[$normPath])) {
            return self::$directoryCache[$normPath];
        }

        if (!is_dir($directoryPath)) {
            return [];
        }

        $items = [];
        $files = glob($directoryPath . '/*.php');
        if (is_array($files)) {
            foreach ($files as $file) {
                $key = pathinfo($file, PATHINFO_FILENAME);
                $items[$key] = self::loadFile($file);
            }
        }

        if ($normPath === $defaultConfigPath) {
            self::$directoryCache[$normPath] = $items;
        }

        return $items;
    }

    public static function getCachePath(): string
    {
        return Path::storage('framework/cache/config.cache.php');
    }

    public static function compileCache(?string $cachePath = null): int
    {
        $path = $cachePath ?? self::getCachePath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $configs = self::loadDirectory(Path::config());
        $content = "<?php\n\ndeclare(strict_types=1);\n\nreturn " . var_export($configs, true) . ";\n";
        file_put_contents($path, $content, LOCK_EX);

        return count($configs);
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
