<?php

declare(strict_types=1);

if (!defined('APP_NAME')) {
    define('APP_NAME', 'Manux');
}

use App\Core\App;
use App\Core\Config;
use App\Core\Container;
use App\Exceptions\GlobalErrorHandler;
use App\Http\Pipeline;
use App\Http\Middlewares\RequestIdMiddleware;
use App\Http\Middlewares\ErrorHandlingMiddleware;
use App\Http\Middlewares\LocaleMiddleware;
use App\Http\Middlewares\SecurityHeadersMiddleware;
use App\Http\Middlewares\CorsMiddleware;
use App\Http\Middlewares\HtmxMiddleware;
use App\Application\Contracts\LoginSecurityInterface;
use App\Http\Middlewares\SecuritySessionMiddleware;
use App\Http\Router;
use App\Http\Middlewares\CsrfMiddleware;
use App\Http\Middlewares\RateLimiterMiddleware;

if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
}

$envPath = __DIR__ . '/../.env';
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
foreach ($providers as $providerClass) {
    $provider = new $providerClass($container);
    $provider->register();
    $provider->boot();
}

$router = new Router($container);
$container->instance(Router::class, $router);
if (file_exists(\App\Core\Path::webRoutes())) {
    \App\Core\Routing\RouteFileLoader::loadForRouter($router, \App\Core\Path::webRoutes());
}
if (file_exists(\App\Core\Path::apiRoutes())) {
    \App\Core\Routing\RouteFileLoader::loadForRouter($router, \App\Core\Path::apiRoutes());
}
if ($container->has(\App\Plugins\PluginManager::class)) {
    $container->get(\App\Plugins\PluginManager::class);
}

$pipeline = new Pipeline();
$pipeline->pipe(new ErrorHandlingMiddleware($container));
$pipeline->pipe(new RequestIdMiddleware());
$pipeline->pipe(new LocaleMiddleware());
$pipeline->pipe(new HtmxMiddleware());
if ($container->has(LoginSecurityInterface::class)) {
    $pipeline->pipe(new SecuritySessionMiddleware($container->get(LoginSecurityInterface::class)));
}
$pipeline->pipe(new SecurityHeadersMiddleware());
$pipeline->pipe(new \App\Http\Middlewares\DemoModeMiddleware());
$pipeline->pipe(new CsrfMiddleware());
$pipeline->pipe(new RateLimiterMiddleware(null, 300, 60, 'global'));
$cache = $container->has(\Psr\SimpleCache\CacheInterface::class)
    ? $container->get(\Psr\SimpleCache\CacheInterface::class)
    : new \App\Cache\Cache();
$container->instance(\Psr\SimpleCache\CacheInterface::class, $cache);
$pipeline->pipe(new \App\Http\Middlewares\IdempotencyMiddleware($cache));

$container->instance(Pipeline::class, $pipeline);

return new App($container, null, $pipeline, $router);
