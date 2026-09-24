<?php

declare(strict_types=1);

use App\Core\FileLoader;

return array_merge(
    (array) FileLoader::load('routes.experience.web_themes'),
    (array) FileLoader::load('routes.experience.web_layout_media'),
    (array) FileLoader::load('routes.experience.web_login_appearance')
);
