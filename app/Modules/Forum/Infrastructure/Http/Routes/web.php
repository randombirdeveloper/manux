<?php

declare(strict_types=1);

use App\Core\FileLoader;

return array_merge(
    (array)FileLoader::load('routes.forum.admin_category_routes'),
    (array)FileLoader::load('routes.forum.admin_taxonomy_routes'),
    (array)FileLoader::load('routes.forum.admin_topic_routes'),
    (array)FileLoader::load('routes.forum.forum_web_routes')
);
