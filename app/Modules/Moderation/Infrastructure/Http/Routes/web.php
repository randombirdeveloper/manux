<?php

declare(strict_types=1);

use App\Core\FileLoader;

return array_merge(
    (array)FileLoader::load('routes.moderation.admin_moderation_routes'),
    (array)FileLoader::load('routes.moderation.queue_routes'),
    (array)FileLoader::load('routes.moderation.report_routes')
);
