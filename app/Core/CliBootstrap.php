<?php

declare(strict_types=1);

namespace App\Core;

final class CliBootstrap
{
    public static function init(): Container
    {
        $rootDir = dirname(__DIR__, 2);

        $autoloadPath = $rootDir . '/vendor/autoload.php';
        if (file_exists($autoloadPath)) {
            require_once $autoloadPath;
        }

        $envPath = $rootDir . '/.env';
        if (file_exists($envPath)) {
            foreach ((array) file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim((string) $line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }
                if (str_contains($line, '=')) {
                    [$key, $val] = explode('=', $line, 2);
                    $val = trim($val, "\"' ");
                    $k = trim($key);
                    if (!isset($_ENV[$k])) {
                        $_ENV[$k] = $val;
                        putenv($k . '=' . $val);
                    }
                }
            }
        }

        $container = new Container();
        $providers = ConfigLoader::loadFile($rootDir . '/config/providers.php');
        if (is_array($providers)) {
            foreach ($providers as $providerClass) {
                if (is_string($providerClass) && class_exists($providerClass)) {
                    $provider = new $providerClass($container);
                    if ($provider instanceof ServiceProvider) {
                        $provider->register();
                        $provider->boot();
                    }
                }
            }
        }

        return $container;
    }
}
