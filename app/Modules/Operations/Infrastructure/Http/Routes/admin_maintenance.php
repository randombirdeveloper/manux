<?php

declare(strict_types=1);

use App\Core\FileLoader;

return array_merge(
    (array) FileLoader::load('routes.operations.admin_feeds_maintenance'),
    (array) FileLoader::load('routes.operations.admin_system_ops')
);
