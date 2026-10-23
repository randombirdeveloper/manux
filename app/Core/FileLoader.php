<?php

declare(strict_types=1);

namespace App\Core;

final class FileLoader
{
    private static ?array $registry = null;
    private static array $requiredValues = [];

    public static function load(string $nameOrPath, array $variables = []): mixed
    {
        $resolvedPath = self::path($nameOrPath);
        if (!file_exists($resolvedPath)) {
            return [];
        }

        $realPath = realpath($resolvedPath) ?: $resolvedPath;

        $result = (static function (string $__path, array $__variables): mixed {
            extract($__variables, EXTR_SKIP);
            return require $__path;
        })($resolvedPath, $variables);

        self::$requiredValues[$realPath] = $result;
        return $result;
    }

    public static function path(string $nameOrPath): string
    {
        self::ensureLoaded();

        if (isset(self::$registry[$nameOrPath])) {
            return self::resolveExistingAlternate(Path::base((string) self::$registry[$nameOrPath]));
        }

        if (file_exists($nameOrPath)) {
            return $nameOrPath;
        }

        $directAlt = self::resolveExistingAlternate($nameOrPath);
        if ($directAlt !== $nameOrPath && file_exists($directAlt)) {
            return $directAlt;
        }

        return self::resolveExistingAlternate(Path::base($nameOrPath));
    }

    private static function resolveExistingAlternate(string $path): string
    {
        if (file_exists($path)) {
            return $path;
        }
        if (str_ends_with($path, '.php')) {
            $twigPath = substr($path, 0, -4) . '.twig';
            if (file_exists($twigPath)) {
                return $twigPath;
            }
        } elseif (str_ends_with($path, '.twig')) {
            $phpPath = substr($path, 0, -5) . '.php';
            if (file_exists($phpPath)) {
                return $phpPath;
            }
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

        $realPath = realpath($resolvedPath) ?: $resolvedPath;
        if (array_key_exists($realPath, self::$requiredValues)) {
            return self::$requiredValues[$realPath];
        }

        $result = (static function (string $__path, array $__variables): mixed {
            extract($__variables, EXTR_SKIP);
            return require_once $__path;
        })($resolvedPath, $variables);

        if ($result === true) {
            $content = (string)@file_get_contents($resolvedPath);
            if (str_contains($content, 'return ') && !preg_match('/\b(class|interface|trait|enum|function)\b/i', $content)) {
                $result = (static function (string $__path, array $__variables): mixed {
                    extract($__variables, EXTR_SKIP);
                    return require $__path;
                })($resolvedPath, $variables);
            }
        }

        self::$requiredValues[$realPath] = $result;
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
