<?php

declare(strict_types=1);

$controller = 'App\\Plugins\\AnimeEmotesPlugin\\Controllers\\AnimeEmotesApiController';

return [
    'api.v1.emotes.catalog' => ['name' => 'api.v1.emotes.catalog', 'callback' => [$controller, 'catalog'], 'methods' => ['GET'], 'path' => '/api/v1/emotes/catalog'],
    'api.v1.emotes.search' => ['name' => 'api.v1.emotes.search', 'callback' => [$controller, 'search'], 'methods' => ['GET'], 'path' => '/api/v1/emotes/search'],
];
