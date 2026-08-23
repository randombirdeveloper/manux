<?php

declare(strict_types=1);

use App\Core\App;
use App\Core\Container;

$container = new Container();

$providers = require __DIR__ . '/../config/providers.php';
foreach ($providers as $providerClass) {
    $provider = new $providerClass($container);
    $provider->register();
    $provider->boot();
}

return new App($container);
