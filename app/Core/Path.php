<?php

declare(strict_types=1);

namespace App\Core;

final class Path
{
    private static ?string $basePath = null;

    public static function setBasePath(string $path): void
    {
        self::$basePath = rtrim($path, '/\\');
    }

    public static function base(string $path = ''): string
    {
        self::$basePath ??= dirname(__DIR__, 2);
        return $path === '' ? self::$basePath : self::$basePath . '/' . ltrim($path, '/\\');
    }

    public static function app(string $path = ''): string
    {
        return self::base('app' . ($path === '' ? '' : '/' . ltrim($path, '/\\')));
    }

    public static function config(string $path = ''): string
    {
        return self::base('config' . ($path === '' ? '' : '/' . ltrim($path, '/\\')));
    }

    public static function routes(string $path = ''): string
    {
        return self::base('routes' . ($path === '' ? '' : '/' . ltrim($path, '/\\')));
    }

    public static function storage(string $path = ''): string
    {
        return self::base('storage' . ($path === '' ? '' : '/' . ltrim($path, '/\\')));
    }

    public static function public(string $path = ''): string
    {
        return self::base('public' . ($path === '' ? '' : '/' . ltrim($path, '/\\')));
    }

    public static function themes(string $path = ''): string
    {
        return self::base('themes' . ($path === '' ? '' : '/' . ltrim($path, '/\\')));
    }

    public static function themePartial(string $theme, string $partial): string
    {
        return self::themes($theme . '/partials/' . ltrim($partial, '/\\'));
    }

    public static function lang(string $path = ''): string
    {
        return self::base('lang' . ($path === '' ? '' : '/' . ltrim($path, '/\\')));
    }

    public static function resources(string $path = ''): string
    {
        return self::base('resources' . ($path === '' ? '' : '/' . ltrim($path, '/\\')));
    }

    public static function module(string $module, string $path = ''): string
    {
        return self::app('Modules/' . $module . ($path === '' ? '' : '/' . ltrim($path, '/\\')));
    }

    public static function plugin(string $plugin, string $path = ''): string
    {
        return self::app('Plugins/' . $plugin . ($path === '' ? '' : '/' . ltrim($path, '/\\')));
    }

    public static function database(string $path = ''): string
    {
        return self::base('database' . ($path === '' ? '' : '/' . ltrim($path, '/\\')));
    }

    public static function databaseConfig(): string
    {
        return self::config('database.php');
    }

    public static function filesystemsConfig(): string
    {
        return self::config('filesystems.php');
    }

    public static function securityConfig(): string
    {
        return self::config('security.php');
    }

    public static function modulesConfig(): string
    {
        return self::config('modules.php');
    }

    public static function providersConfig(): string
    {
        return self::config('providers.php');
    }

    public static function apiConfig(): string
    {
        return self::config('api.php');
    }

    public static function localizationConfig(): string
    {
        return self::config('localization.php');
    }

    public static function routeRegistry(): string
    {
        return self::routes('route_registry.php');
    }

    public static function webRoutes(): string
    {
        return self::routes('web.php');
    }

    public static function apiRoutes(): string
    {
        return self::routes('api.php');
    }

    public static function entityMetadata(): string
    {
        return self::app('Infrastructure/Persistence/Metadata/entity_metadata.php');
    }

    public static function assetManifest(): string
    {
        return self::public('assets/manifest.json');
    }
}
