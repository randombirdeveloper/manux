<?php

declare(strict_types=1);

use App\Core\FileLoader;

return array_merge(
    (array)FileLoader::load('routes.forum.category_api'),
    (array)FileLoader::load('routes.forum.post_api'),
    (array)FileLoader::load('routes.forum.thread_api')
);
