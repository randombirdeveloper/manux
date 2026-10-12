<?php

declare(strict_types=1);

use App\Core\FileLoader;

return array_merge(
    (array)FileLoader::load('routes.identity_access.auth_api'),
    (array)FileLoader::load('routes.identity_access.auth_passkey_api'),
    (array)FileLoader::load('routes.identity_access.social_api'),
    (array)FileLoader::load('routes.identity_access.user_account_api')
);
