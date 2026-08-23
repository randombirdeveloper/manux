<?php

declare(strict_types=1);

use App\Core\App;
use App\Core\Container;
use App\Http\Pipeline;
use App\Http\Middlewares\RequestIdMiddleware;
use App\Http\Middlewares\LocaleMiddleware;
use App\Http\Middlewares\SecurityHeadersMiddleware;
use App\Http\Middlewares\CorsMiddleware;

$container = Container::getInstance();

$providers = require __DIR__ . '/../config/providers.php';
foreach ($providers as $providerClass) {
    $provider = new $providerClass($container);
    $provider->register();
    $provider->boot();
}

$pipeline = new Pipeline();
$pipeline->pipe(new RequestIdMiddleware());
$pipeline->pipe(new LocaleMiddleware());
$pipeline->pipe(new SecurityHeadersMiddleware());
$pipeline->pipe(new CorsMiddleware());

$container->instance(Pipeline::class, $pipeline);

return new App($container, null, $pipeline);

