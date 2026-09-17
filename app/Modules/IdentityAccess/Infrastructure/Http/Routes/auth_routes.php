<?php

declare(strict_types=1);

use App\Core\FileLoader;

return array_merge(
    (array) FileLoader::load('routes.identity_access.auth_routes_login_register'),
    (array) FileLoader::load('routes.identity_access.auth_routes_password_oauth')
);
