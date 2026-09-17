<?php

declare(strict_types=1);

use App\Core\FileLoader;

return array_merge(
    (array) FileLoader::load('routes.messaging.api_notifications'),
    (array) FileLoader::load('routes.messaging.api_conversations')
);
