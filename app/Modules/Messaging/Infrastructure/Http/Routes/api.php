<?php

declare(strict_types=1);

use App\Core\FileLoader;

return array_merge(
    (array) FileLoader::load('routes.messaging.api_notifications'),
    (array) FileLoader::load('routes.messaging.api_conversations'),
    [
        'api.v1.post.webhooks.inbound_reply' => [
            'name' => 'api.v1.post.webhooks.inbound_reply',
            'scope' => 'api',
            'methods' => ['POST'],
            'path' => '/api/v1/webhooks/inbound-reply',
            'callback' => ['App\\Http\\Controllers\\Api\\V1\\InboundReplyApiController', 'handle'],
            'authenticated' => false,
            'permission' => null,
        ],
    ]
);
