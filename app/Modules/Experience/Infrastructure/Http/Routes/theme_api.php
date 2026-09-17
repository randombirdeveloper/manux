<?php

declare(strict_types=1);

use App\Core\FileLoader;

return array_merge(
    (array) FileLoader::load('routes.experience.theme_api_customizer'),
    (array) FileLoader::load('routes.experience.theme_api_marketplace')
);
