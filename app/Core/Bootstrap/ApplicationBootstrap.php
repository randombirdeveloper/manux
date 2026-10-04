<?php

declare(strict_types=1);

namespace App\Core\Bootstrap;

use App\Adapters\AppBootCoordinator;
use App\Console\Kernel as ConsoleKernel;
use App\Core\App;
use App\Core\Config;
use App\Core\ConfigLoader;
use App\Core\Container;
use App\Core\Path;
use App\Core\Routing\RouteFileLoader;
use App\Core\Security\EnvironmentGuard;
use App\Exceptions\GlobalErrorHandler;
use App\Http\Pipeline;
use App\Http\PipelineFactory;
use App\Http\Router;

final class ApplicationBootstrap
{
    private static bool $bootstrapped = false;

    public static function createHttpApp(?string $baseDir = null): App
    {
        $base = $baseDir ?? Path::base();
        self::initializeEnvironment($base);
        self::initializeCore();

        $container = Container::getInstance();
        $providers = self::registerProviders($container);

        $router = new Router($container);
        $container->instance(Router::class, $router);

        self::loadRoutes($router);

        $bootCoordinator = new AppBootCoordinator($base);
        $bootCoordinator->boot($container, $router);

        self::bootProviders($providers);

        $pipelineFactory = new PipelineFactory($container);
        $pipeline = $pipelineFactory->create();
        $container->instance(Pipeline::class, $pipeline);

        return new App($container, null, $pipeline, $router);
    }

    public static function createConsoleKernel(?string $baseDir = null): ConsoleKernel
    {
        $base = $baseDir ?? Path::base();
        self::initializeEnvironment($base);
        self::initializeCore();

        $container = Container::getInstance();
        $providers = self::registerProviders($container);

        $bootCoordinator = new AppBootCoordinator($base);
        $bootCoordinator->boot($container);

        self::bootProviders($providers);

        return new ConsoleKernel($container);
    }

    public static function initializeEnvironment(string $baseDir): void
    {
        if (!defined('APP_NAME')) {
            define('APP_NAME', (string)($_ENV['APP_NAME'] ?? getenv('APP_NAME') ?: 'Manux'));
        }

        $envPath = $baseDir . '/.env';
        if (file_exists($envPath)) {
            $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (is_array($lines)) {
                foreach ($lines as $line) {
                    $line = trim($line);
                    if ($line === '' || str_starts_with($line, '#')) {
                        continue;
                    }
                    if (str_contains($line, '=')) {
                        [$key, $val] = explode('=', $line, 2);
                        $val = trim($val, "\"' ");
                        $k = trim($key);
                        $existing = getenv($k);
                        if ($existing !== false) {
                            $_ENV[$k] = $existing;
                        } elseif (!isset($_ENV[$k])) {
                            $_ENV[$k] = $val;
                            putenv($k . '=' . $val);
                        }
                    }
                }
            }
        }

        $guard = new EnvironmentGuard();
        $guard->validate();
    }

    public static function initializeCore(): void
    {
        if (!self::$bootstrapped) {
            GlobalErrorHandler::register();
            Config::load(Path::config());
            self::$bootstrapped = true;
        }
    }

    private static function registerProviders(Container $container): array
    {
        $providers = (array)ConfigLoader::loadFile(Path::providersConfig());
        $instantiated = [];

        foreach ($providers as $providerClass) {
            if (class_exists($providerClass)) {
                $provider = new $providerClass($container);
                if (method_exists($provider, 'register')) {
                    $provider->register();
                }
                $instantiated[] = $provider;
            }
        }

        return $instantiated;
    }

    private static function bootProviders(array $providers): void
    {
        foreach ($providers as $provider) {
            if (method_exists($provider, 'boot')) {
                $provider->boot();
            }
        }
    }

    private static function loadRoutes(Router $router): void
    {
        if (file_exists(Path::webRoutes())) {
            RouteFileLoader::loadForRouter($router, Path::webRoutes());
        }
        if (file_exists(Path::apiRoutes())) {
            RouteFileLoader::loadForRouter($router, Path::apiRoutes());
        }
    }

    public static function reset(): void
    {
        self::$bootstrapped = false;
    }
}
