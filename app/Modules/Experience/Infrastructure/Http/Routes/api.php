<?php

declare(strict_types=1);

use App\Core\FileLoader;

return array_merge(
    (array)FileLoader::load('routes.experience.design_api'),
    (array)FileLoader::load('routes.experience.layout_api'),
    (array)FileLoader::load('routes.experience.theme_api')
);
