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
            if (!isset($_ENV[trim($key)])) {
                $_ENV[trim($key)] = $val;
                putenv(trim($key) . '=' . $val);
            }
        }
    }
}

GlobalErrorHandler::register();

Config::load(__DIR__ . '/../config');

$container = Container::getInstance();

$providers = require __DIR__ . '/../config/providers.php';
foreach ($providers as $providerClass) {
    $provider = new $providerClass($container);
    $provider->register();
    $provider->boot();
}

use App\Http\Router;

$router = new Router($container);
if (file_exists(__DIR__ . '/../routes/web.php')) {
    require __DIR__ . '/../routes/web.php';
}
if (file_exists(__DIR__ . '/../routes/api.php')) {
    require __DIR__ . '/../routes/api.php';
}
$container->instance(Router::class, $router);

use App\Http\Middlewares\CsrfMiddleware;
use App\Http\Middlewares\RateLimiterMiddleware;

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
