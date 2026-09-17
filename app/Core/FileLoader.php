<?php

declare(strict_types=1);

namespace App\Core;

final class FileLoader
{
    private static ?array $registry = null;

    public static function load(string $nameOrPath, array $variables = []): mixed
    {
        $resolvedPath = self::path($nameOrPath);
        if (!file_exists($resolvedPath)) {
            return [];
        }

        return (static function (string $__path, array $__variables): mixed {
            extract($__variables, EXTR_SKIP);
            return require $__path;
        })($resolvedPath, $variables);
    }

    public static function path(string $nameOrPath): string
    {
        self::ensureLoaded();

        if (isset(self::$registry[$nameOrPath])) {
            return Path::base((string) self::$registry[$nameOrPath]);
        }

        if (file_exists($nameOrPath)) {
            return $nameOrPath;
        }

        return Path::base($nameOrPath);
    }

    public static function has(string $name): bool
    {
        self::ensureLoaded();
        return isset(self::$registry[$name]);
    }

    public static function register(string $name, string $relativePath): void
    {
        self::ensureLoaded();
        self::$registry[$name] = $relativePath;
    }

    public static function require(string $nameOrPath, array $variables = []): mixed
    {
        return self::load($nameOrPath, $variables);
    }

    public static function requireOnce(string $nameOrPath, array $variables = []): mixed
    {
        $resolvedPath = self::path($nameOrPath);
        if (!file_exists($resolvedPath)) {
            return [];
        }

        return (static function (string $__path, array $__variables): mixed {
            extract($__variables, EXTR_SKIP);
            return require_once $__path;
        })($resolvedPath, $variables);
    }

    public static function include(string $nameOrPath, array $data = []): void
    {
        \App\View\ViewRenderer::include($nameOrPath, $data);
    }

    public static function capture(string $nameOrPath, array $data = []): string
    {
        return \App\View\ViewRenderer::capture($nameOrPath, $data);
    }

    private static function ensureLoaded(): void
    {
        if (self::$registry !== null) {
            return;
        }

        self::$registry = [];
        $configPath = Path::config('files.php');
        if (file_exists($configPath)) {
            $loaded = (static function (string $__p): mixed {
                return require $__p;
            })($configPath);
            if (is_array($loaded)) {
                self::$registry = $loaded;
            }
        }
    }
}
