<?php

declare(strict_types=1);

use App\Core\FileLoader;

return array_merge(
    (array) FileLoader::load('plugin.media_library.routes.api_media_library'),
    (array) FileLoader::load('plugin.media_library.routes.api_collections'),
    (array) FileLoader::load('plugin.media_library.routes.api_tierlists_admin')
);
