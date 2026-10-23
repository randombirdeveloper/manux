<?php

declare(strict_types=1);

namespace App\Installer\Services;

final class RequirementChecker
{
    private const REQUIRED_PHP_VERSION = '8.3.0';

    private const REQUIRED_EXTENSIONS = [
        'pdo',
        'pdo_mysql',
        'intl',
        'mbstring',
        'openssl',
        'json',
        'session',
        'filter',
        'fileinfo',
        'curl',
        'zip',
    ];

    private const WRITABLE_PATHS = [
        'storage',
        'storage/logs',
        'storage/locks',
        'storage/framework',
        'storage/framework/cache',
        'storage/framework/views',
        'storage/framework/sessions',
        'storage/framework/queue',
        'storage/backups',
        'public/uploads',
        'plugins',
    ];

    public function check(string $baseDir): array
    {
        $phpOk = version_compare(PHP_VERSION, self::REQUIRED_PHP_VERSION, '>=');
        $extensions = [];
        $allExtensionsOk = true;

        foreach (self::REQUIRED_EXTENSIONS as $ext) {
            $loaded = extension_loaded($ext);
            if ($ext === 'pdo_mysql' && !$loaded && extension_loaded('pdo_sqlite')) {
                $loaded = true;
            }
            if ($ext === 'intl' && !$loaded && class_exists(\Normalizer::class)) {
                $loaded = true;
            }
            if (!$loaded) {
                $allExtensionsOk = false;
            }
            $extensions[$ext] = $loaded;
        }

        $directories = [];
        $allDirsOk = true;

        foreach (self::WRITABLE_PATHS as $path) {
            $fullPath = rtrim($baseDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . trim($path, '/\\');
            if (!is_dir($fullPath)) {
                @mkdir($fullPath, 0775, true);
            }
            $isWritable = is_dir($fullPath) && is_writable($fullPath);
            if (!$isWritable) {
                $allDirsOk = false;
            }
            $directories[$path] = $isWritable;
        }

        $passed = $phpOk && $allExtensionsOk && $allDirsOk;

        return [
            'passed' => $passed,
            'php' => [
                'current' => PHP_VERSION,
                'required' => self::REQUIRED_PHP_VERSION,
                'ok' => $phpOk,
            ],
            'extensions' => $extensions,
            'directories' => $directories,
        ];
    }
}
