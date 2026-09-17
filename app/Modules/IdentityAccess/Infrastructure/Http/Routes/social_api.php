<?php

declare(strict_types=1);

use App\Core\FileLoader;

return array_merge(
    (array) FileLoader::load('routes.identity_access.social_api_relations'),
    (array) FileLoader::load('routes.identity_access.social_api_profile_privacy')
);
