<?php

declare(strict_types=1);

namespace App\Core\Bootstrap;

use App\Adapters\AppBootCoordinator;
use App\Console\Kernel as ConsoleKernel;
use App\Core\App;
use App\Core\Config;
use App\Core\Container;
use App\Core\Path;
use App\Core\Security\EnvironmentGuard;
use App\Exceptions\GlobalErrorHandler;
use App\Http\Pipeline;
use App\Http\PipelineFactory;
use App\Http\Router;

final class ApplicationBootstrap
{
    private static bool $bootstrapped = false;
    private static array $loadedEnvPaths = [];

    public static function createHttpApp(?string $baseDir = null): App
    {
        $base = $baseDir ?? Path::base();
        self::initializeEnvironment($base);
        self::initializeCore();

        $container = new Container();
        $container->loadCompiledCache();

        $router = new Router($container);
        $container->instance(Router::class, $router);

        $bootCoordinator = new AppBootCoordinator(rootDir: $base, container: $container, router: $router);
        $bootCoordinator->boot($container, $router);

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

        $container = new Container();
        $container->loadCompiledCache();

        $bootCoordinator = new AppBootCoordinator(rootDir: $base, container: $container);
        $bootCoordinator->boot($container);

        return new ConsoleKernel($container);
    }

    public static function initializeEnvironment(string $baseDir): void
    {
        if (!defined('APP_NAME')) {
            define('APP_NAME', (string)($_ENV['APP_NAME'] ?? getenv('APP_NAME') ?: 'Manux'));
        }

        $envPath = $baseDir . '/.env';
        if (!isset(self::$loadedEnvPaths[$envPath]) && file_exists($envPath)) {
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
                        if (isset($_ENV[$k])) {
                            putenv($k . '=' . (string)$_ENV[$k]);
                        } elseif (($existing = getenv($k)) !== false) {
                            $_ENV[$k] = $existing;
                        } else {
                            $_ENV[$k] = $val;
                            putenv($k . '=' . $val);
                        }
                    }
                }
            }
            self::$loadedEnvPaths[$envPath] = true;
        }

        $guard = new EnvironmentGuard();
        $guard->validate();
    }

    public static function initializeCore(): void
    {
        if (!self::$bootstrapped) {
            \App\Security\Session\SessionConfigurator::configure();
            GlobalErrorHandler::register();
            Config::load(Path::config());
            self::$bootstrapped = true;
        }
    }

    public static function reset(): void
    {
        self::$bootstrapped = false;
        self::$loadedEnvPaths = [];
    }
}
