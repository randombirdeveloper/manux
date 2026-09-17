<?php

declare(strict_types=1);

use App\Core\FileLoader;

return array_merge(
    (array) FileLoader::load('routes.identity_access.user_account_profile_api'),
    (array) FileLoader::load('routes.identity_access.user_account_security_media_api')
);
