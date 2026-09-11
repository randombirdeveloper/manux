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

        $configFile = \App\Core\Path::filesystemsConfig();
        $root = null;
        if (file_exists($configFile)) {
            $config = \App\Core\ConfigLoader::loadFile($configFile);
            $root = $config['disks']['local']['root'] ?? null;
        }

        return new LocalDriver($root ?? \App\Core\Path::public('uploads'));
    }
}
