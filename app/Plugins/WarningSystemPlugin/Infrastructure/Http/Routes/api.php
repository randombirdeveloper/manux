<?php

declare(strict_types=1);

$controller = 'App\\Plugins\\WarningSystemPlugin\\Controllers\\WarningApiController';

return [
    'api.v1.get.warnings.reasons' => ['name' => 'api.v1.get.warnings.reasons', 'callback' => [$controller, 'reasons'], 'methods' => ['GET'], 'path' => '/api/v1/warnings/reasons'],
    'api.v1.get.warnings.user' => ['name' => 'api.v1.get.warnings.user', 'callback' => [$controller, 'userWarnings'], 'methods' => ['GET'], 'path' => '/api/v1/warnings/user/{id}'],
    'api.v1.post.warnings.issue' => ['name' => 'api.v1.post.warnings.issue', 'callback' => [$controller, 'issue'], 'methods' => ['POST'], 'path' => '/api/v1/warnings/issue'],
    'api.v1.post.warnings.revoke' => ['name' => 'api.v1.post.warnings.revoke', 'callback' => [$controller, 'revoke'], 'methods' => ['POST'], 'path' => '/api/v1/warnings/revoke/{id}'],
];
