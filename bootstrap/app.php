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
$pipeline->pipe(new SecurityHeadersMiddleware());
$pipeline->pipe(new \App\Http\Middlewares\AdminAuthMiddleware());
$pipeline->pipe(new \App\Http\Middlewares\DemoModeMiddleware());
$pipeline->pipe(new CsrfMiddleware());
$pipeline->pipe(new RateLimiterMiddleware(null, 300, 60, 'global'));

$container->instance(Pipeline::class, $pipeline);

return new App($container, null, $pipeline, $router);
