<?php

declare(strict_types=1);

return array_merge(
    \App\Core\FileLoader::load('metadata.forum.category'),
    \App\Core\FileLoader::load('metadata.forum.thread'),
    \App\Core\FileLoader::load('metadata.forum.post'),
    \App\Core\FileLoader::load('metadata.forum.topic_template')
);
