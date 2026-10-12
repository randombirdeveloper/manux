<?php

declare(strict_types=1);

$controller = 'App\\Plugins\\TopicDraftPlugin\\Controllers\\DraftApiController';

return [
    'api.v1.get.drafts' => ['name' => 'api.v1.get.drafts', 'callback' => [$controller, 'get'], 'methods' => ['GET'], 'path' => '/api/v1/drafts/get'],
    'api.v1.post.drafts.save' => ['name' => 'api.v1.post.drafts.save', 'callback' => [$controller, 'save'], 'methods' => ['POST'], 'path' => '/api/v1/drafts/save'],
    'api.v1.post.drafts.delete' => ['name' => 'api.v1.post.drafts.delete', 'callback' => [$controller, 'delete'], 'methods' => ['POST'], 'path' => '/api/v1/drafts/delete'],
];
