<?php

declare(strict_types=1);

use App\Core\FileLoader;

return array_merge(
    (array) FileLoader::load('routes.forum.admin_prefix_routes'),
    (array) FileLoader::load('routes.forum.admin_tag_routes')
);
