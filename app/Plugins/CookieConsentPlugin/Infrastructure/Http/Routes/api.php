<?php

declare(strict_types=1);

$apiController = 'App\\Plugins\\CookieConsentPlugin\\Controllers\\CookieConsentApiController';

return [
    'api.v1.cookie_consent.save' => ['name' => 'api.v1.cookie_consent.save', 'callback' => [$apiController, 'save'], 'methods' => ['POST'], 'path' => '/api/v1/kvkk-compliance/save'],
    'api.v1.cookie_consent.status' => ['name' => 'api.v1.cookie_consent.status', 'callback' => [$apiController, 'status'], 'methods' => ['GET'], 'path' => '/api/v1/kvkk-compliance/status'],
];
