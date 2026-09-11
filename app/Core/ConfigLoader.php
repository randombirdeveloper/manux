<?php

declare(strict_types=1);

namespace App\Core;

final class ConfigLoader
{
    public static function loadFile(string $filePath): mixed
    {
        if (!file_exists($filePath)) {
            return [];
        }

        return require $filePath;
    }

    public static function loadDirectory(string $directoryPath): array
    {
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

        return $items;
    }
}
