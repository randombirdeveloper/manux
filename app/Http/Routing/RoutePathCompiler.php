<?php

declare(strict_types=1);

namespace App\Http\Routing;

class RoutePathCompiler
{
    public static function compileFullPath(string $prefix, string $path): string
    {
        $fullPath = rtrim($prefix . '/' . trim($path, '/'), '/');
        return $fullPath === '' ? '/' : $fullPath;
    }

    public static function compilePattern(string $fullPath): ?string
    {
        if (!str_contains($fullPath, '{')) {
            return null;
        }

        $compiledPattern = preg_replace_callback('/\{([a-zA-Z0-9_]+)(?::([^}]+))?\}/', function ($matches) {
            $param = $matches[1];
            $regex = $matches[2] ?? '[^/]+';
            return '(?P<' . $param . '>' . $regex . ')';
        }, $fullPath);

        return '#^' . $compiledPattern . '$#';
    }
}
