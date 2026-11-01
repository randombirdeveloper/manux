<?php

declare(strict_types=1);

namespace App\Core;

final class FileLoader
{
    private static ?array $registry = null;
    private static array $requiredValues = [];
    private static array $pathCache = [];

    public static function load(string $nameOrPath, array $variables = []): mixed
    {
        $resolvedPath = self::path($nameOrPath);
        if (!file_exists($resolvedPath)) {
            return [];
        }

        $result = (static function (string $__path, array $__variables): mixed {
            extract($__variables, EXTR_SKIP);
            return require $__path;
        })($resolvedPath, $variables);

        self::$requiredValues[$resolvedPath] = $result;
        return $result;
    }

    public static function path(string $nameOrPath): string
    {
        if (isset(self::$pathCache[$nameOrPath])) {
            return self::$pathCache[$nameOrPath];
        }

        self::ensureLoaded();

        if (isset(self::$registry[$nameOrPath])) {
            return self::$pathCache[$nameOrPath] = Path::base((string) self::$registry[$nameOrPath]);
        }

        if (file_exists($nameOrPath)) {
            return self::$pathCache[$nameOrPath] = $nameOrPath;
        }

        $directAlt = self::resolveExistingAlternate($nameOrPath);
        if ($directAlt !== $nameOrPath && file_exists($directAlt)) {
            return self::$pathCache[$nameOrPath] = $directAlt;
        }

        return self::$pathCache[$nameOrPath] = self::resolveExistingAlternate(Path::base($nameOrPath));
    }

    private static function resolveExistingAlternate(string $path): string
    {
        if (!str_ends_with($path, '.php') || file_exists($path)) {
            return $path;
        }
        $twigPath = substr($path, 0, -4) . '.twig';
        if (file_exists($twigPath)) {
            return $twigPath;
        }
        return $path;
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
        unset(self::$pathCache[$name]);
    }

    public static function require(string $nameOrPath, array $variables = []): mixed
    {
        return self::load($nameOrPath, $variables);
    }

    public static function requireOnce(string $nameOrPath, array $variables = []): mixed
    {
        $resolvedPath = self::path($nameOrPath);
        if (array_key_exists($resolvedPath, self::$requiredValues)) {
            return self::$requiredValues[$resolvedPath];
        }

        if (!file_exists($resolvedPath)) {
            return [];
        }

        $result = (static function (string $__path, array $__variables): mixed {
            extract($__variables, EXTR_SKIP);
            return require_once $__path;
        })($resolvedPath, $variables);

        if ($result === true && !str_contains($resolvedPath, 'vendor') && !str_contains($resolvedPath, 'Helpers') && !str_ends_with($resolvedPath, 'helpers.php')) {
            $content = (string)@file_get_contents($resolvedPath);
            if (str_contains($content, 'return ') && !preg_match('/\b(class|interface|trait|enum|function)\b/i', $content)) {
                $result = (static function (string $__path, array $__variables): mixed {
                    extract($__variables, EXTR_SKIP);
                    return require $__path;
                })($resolvedPath, $variables);
            }
        }

        self::$requiredValues[$resolvedPath] = $result;
        return $result;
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
