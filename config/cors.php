<?php

declare(strict_types=1);

return [
    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string)($_ENV['CORS_ALLOWED_ORIGINS'] ?? ''))))),
    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
    'allowed_headers' => ['Content-Type', 'Authorization', 'X-Requested-With', 'X-Correlation-ID', 'X-Tenant-ID', 'Idempotency-Key'],
    'exposed_headers' => ['X-Correlation-ID', 'X-Total-Count'],
    'max_age' => 86400,
    'supports_credentials' => filter_var($_ENV['CORS_SUPPORTS_CREDENTIALS'] ?? false, FILTER_VALIDATE_BOOL),
];
