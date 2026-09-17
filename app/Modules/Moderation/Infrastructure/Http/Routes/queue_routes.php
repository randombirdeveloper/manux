<?php

declare(strict_types=1);

use App\Core\FileLoader;

return array_merge(
    (array) FileLoader::load('routes.moderation.queue_thread_routes'),
    (array) FileLoader::load('routes.moderation.queue_post_routes')
);
