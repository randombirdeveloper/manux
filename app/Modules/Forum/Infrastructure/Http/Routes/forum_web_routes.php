<?php

declare(strict_types=1);

use App\Core\FileLoader;

return array_merge(
    (array) FileLoader::load('routes.forum.forum_web_read_routes'),
    (array) FileLoader::load('routes.forum.forum_web_write_routes')
);
