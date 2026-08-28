<?php

declare(strict_types=1);

return [
    'allowed_origins' => explode(',', $_ENV['CORS_ALLOWED_ORIGINS'] ?? '*'),
    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
    'allowed_headers' => ['Content-Type', 'Authorization', 'X-Requested-With', 'X-Correlation-ID', 'X-Tenant-ID', 'Idempotency-Key'],
    'exposed_headers' => ['X-Correlation-ID', 'X-Total-Count'],
    'max_age' => 86400,
    'supports_credentials' => true,
];
