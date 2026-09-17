<?php

declare(strict_types=1);

namespace App\Core;

final class CliBootstrap
{
    public static function init(): Container
    {
        $rootDir = Path::base();

        $autoloadPath = FileLoader::path('vendor.autoload');
        if (file_exists($autoloadPath)) {
            require_once $autoloadPath;
        }

        $envPath = Path::base('.env');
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
        $providers = ConfigLoader::loadFile(Path::providersConfig());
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

        $bootCoordinator = new \App\Adapters\AppBootCoordinator();
        $bootCoordinator->boot($container);

        return $container;
    }
}
