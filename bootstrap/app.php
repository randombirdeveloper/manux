<?php

declare(strict_types=1);

if (!defined('APP_NAME')) {
    define('APP_NAME', (string)($_ENV['APP_NAME'] ?? getenv('APP_NAME') ?: 'Manux'));
}

use App\Core\App;
use App\Core\Config;
use App\Core\Container;
use App\Exceptions\GlobalErrorHandler;
use App\Http\Pipeline;
use App\Http\PipelineFactory;
use App\Http\Router;

$baseDir = dirname(__DIR__);
$autoloadPath = $baseDir . '/vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
}

$envPath = $baseDir . '/.env';
if (file_exists($envPath)) {
    foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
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

GlobalErrorHandler::register();

Config::load(\App\Core\Path::config());

$container = Container::getInstance();

$providers = \App\Core\ConfigLoader::loadFile(\App\Core\Path::providersConfig());
$instantiatedProviders = [];
foreach ($providers as $providerClass) {
    if (class_exists($providerClass)) {
        $provider = new $providerClass($container);
        $provider->register();
        $instantiatedProviders[] = $provider;
    }
}

$router = new Router($container);
$container->instance(Router::class, $router);
if (file_exists(\App\Core\Path::webRoutes())) {
    \App\Core\Routing\RouteFileLoader::loadForRouter($router, \App\Core\Path::webRoutes());
}
if (file_exists(\App\Core\Path::apiRoutes())) {
    \App\Core\Routing\RouteFileLoader::loadForRouter($router, \App\Core\Path::apiRoutes());
}
if ($container->has(\App\Core\Features\FeatureAvailabilityInterface::class)) {
    $container->get(\App\Core\Features\FeatureAvailabilityInterface::class);
}

$bootCoordinator = new \App\Adapters\AppBootCoordinator();
$bootCoordinator->boot($container, $router);

foreach ($instantiatedProviders as $provider) {
    $provider->boot();
}

$pipelineFactory = new PipelineFactory($container);
$pipeline = $pipelineFactory->create();
$container->instance(Pipeline::class, $pipeline);

return new App($container, null, $pipeline, $router);
