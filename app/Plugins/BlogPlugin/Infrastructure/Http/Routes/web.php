<?php

declare(strict_types=1);

use App\Core\FileLoader;

return array_merge(
    (array) FileLoader::load('plugin.blog.routes.web_public'),
    (array) FileLoader::load('plugin.blog.routes.web_admin')
);
