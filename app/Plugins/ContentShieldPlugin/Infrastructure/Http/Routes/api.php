<?php

declare(strict_types=1);

return [
    'api.v1.content_shield.analyze' => ['name' => 'api.v1.content_shield.analyze', 'callback' => ['App\\Plugins\\ContentShieldPlugin\\Controllers\\ContentShieldApiController', 'analyze'], 'methods' => ['POST'], 'path' => '/api/v1/content-shield/analyze'],
    'api.v1.content_shield.incidents.action' => ['name' => 'api.v1.content_shield.incidents.action', 'callback' => ['App\\Plugins\\ContentShieldPlugin\\Controllers\\ContentShieldApiController', 'actionIncident'], 'methods' => ['POST'], 'path' => '/api/v1/content-shield/incidents/{id}/action'],
];
