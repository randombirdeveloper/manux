<?php

declare(strict_types=1);

use App\Core\FileLoader;

return array_merge(
    (array)FileLoader::load('routes.identity_access.admin_auth_routes'),
    (array)FileLoader::load('routes.identity_access.admin_member_routes'),
    (array)FileLoader::load('routes.identity_access.admin_role_routes'),
    (array)FileLoader::load('routes.identity_access.auth_routes'),
    (array)FileLoader::load('routes.identity_access.user_profile_routes'),
    (array)FileLoader::load('routes.identity_access.user_settings_routes')
);
