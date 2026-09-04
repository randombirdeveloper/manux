<?php

declare(strict_types=1);

use App\Core\Routing\RouteRegistrar;
use App\Http\Router;

if (isset($router) && $router instanceof Router) {
    $registrar = new RouteRegistrar($router);
    $registrar->registerWebRoutes();
}

if (isset($router)) {
    $router->get('/test-500', function() {
        throw new \Exception("Bu bir 500/505 test hatasıdır! Sayfa tasarımını canlı inceleyebilirsiniz.");
    });
}

