<?php

declare(strict_types=1);

$controller = 'App\\Plugins\\AttachmentPlugin\\Controllers\\AttachmentApiController';

return [
    'api.v1.attachments.store' => ['name' => 'api.v1.attachments.store', 'callback' => [$controller, 'store'], 'methods' => ['POST'], 'path' => '/api/v1/attachments'],
    'api.v1.attachments.upload' => ['name' => 'api.v1.attachments.upload', 'callback' => [$controller, 'upload'], 'methods' => ['POST'], 'path' => '/api/v1/attachments/upload'],
    'api.v1.attachments.import' => ['name' => 'api.v1.attachments.import', 'callback' => [$controller, 'import'], 'methods' => ['POST'], 'path' => '/api/v1/attachments/import'],
    'api.v1.attachments.destroy' => ['name' => 'api.v1.attachments.destroy', 'callback' => [$controller, 'destroy'], 'methods' => ['DELETE'], 'path' => '/api/v1/attachments/{id}'],
    'api.v1.attachments.delete' => ['name' => 'api.v1.attachments.delete', 'callback' => [$controller, 'delete'], 'methods' => ['POST'], 'path' => '/api/v1/attachments/delete/{id}'],
];
