<?php

declare(strict_types=1);

namespace App\Storage;

class StorageFactory
{
    public static function createDefault(): FilesystemInterface
    {
        if (function_exists('app') && app()->has(FilesystemInterface::class)) {
            return app(FilesystemInterface::class);
        }

        $configFile = dirname(__DIR__, 2) . '/config/filesystems.php';
        $root = null;
        if (file_exists($configFile)) {
            $config = require $configFile;
            $root = $config['disks']['local']['root'] ?? null;
        }

        return new LocalDriver($root ?? dirname(__DIR__, 2) . '/public/uploads');
    }
}
