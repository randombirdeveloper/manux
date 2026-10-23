<?php

declare(strict_types=1);

return array_merge(
    (array)\App\Core\FileLoader::load('config.sidebar.content_and_members'),
    (array)\App\Core\FileLoader::load('config.sidebar.appearance_and_system')
);
